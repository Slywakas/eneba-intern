// Claude Code hook (Stop + SessionEnd): exports the current session's transcript to
// chat-logs/<date>_<time>_<session>.md. The file is rebuilt from the full transcript
// every time, so each session owns exactly one file and re-running is always safe.
//
// Manual use: node .claude/hooks/export-chat-log.mjs <path-to-transcript.jsonl>

import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { basename, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const OUTPUT_DIR = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'chat-logs');
// Prompts and responses are never shortened; only tool inputs and outputs are.
const MAX_TOOL_CHARS = 3000;
// These carry the user's own answers, so they are kept whole.
const UNTRUNCATED_TOOLS = new Set(['AskUserQuestion']);

// The repository is submitted for review, so strip what must not be published.
// This is a safety net for common formats, not a guarantee: review before pushing.
const REDACTIONS = [
  [/-----BEGIN [A-Z ]*PRIVATE KEY-----[\s\S]*?-----END [A-Z ]*PRIVATE KEY-----/g, '[REDACTED KEY]'],
  [/\b(?:sk|pk|rk|whsec)[-_][A-Za-z0-9_-]{16,}/g, '[REDACTED KEY]'],
  [/\b(?:gh[pousr]_[A-Za-z0-9]{20,}|github_pat_\w{20,}|AKIA[A-Z0-9]{16})/g, '[REDACTED KEY]'],
  [/\beyJ[\w-]{10,}\.[\w-]{10,}\.[\w-]+/g, '[REDACTED JWT]'],
  [/(\b[a-z][a-z0-9+]*:\/\/[^\s:/@]+:)[^\s@/]+@/gi, '$1[REDACTED]@'],
  [/\b((?:[A-Z0-9]+_)*(?:SECRET|TOKEN|PASSWORD|API_KEY|APP_KEY)(?:_[A-Z0-9]+)*=)[^\s"'\\]+/g, '$1[REDACTED]'],
  [/\b(?!git@|noreply@)[\w.+-]+@(?!example\.)[\w-]+(?:\.[\w-]+)*\.[a-z]{2,}\b/gi, '[REDACTED EMAIL]'],
];

const redact = (text) => REDACTIONS.reduce((out, [pattern, value]) => out.replace(pattern, value), text);

const localTime = (iso) => {
  const d = new Date(iso);
  const pad = (n) => String(n).padStart(2, '0');
  return {
    date: `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`,
    time: `${pad(d.getHours())}:${pad(d.getMinutes())}`,
  };
};

// The fence must be longer than any run of backticks inside the content.
function codeBlock(text, language = '') {
  const longest = Math.max(2, ...(text.match(/`+/g) ?? []).map((run) => run.length));
  const fence = '`'.repeat(longest + 1);
  return `${fence}${language}\n${text}\n${fence}`;
}

const textOf = (content) =>
  typeof content === 'string'
    ? content
    : (content ?? []).map((b) => (b.type === 'text' ? b.text : `[${b.type}]`)).join('\n');

const withoutReminders = (text) =>
  text.replace(/<system-reminder>[\s\S]*?<\/system-reminder>/g, '').trim();

function toolText(text, toolName) {
  const clean = redact(text);
  if (UNTRUNCATED_TOOLS.has(toolName) || clean.length <= MAX_TOOL_CHARS) return clean;
  return `${clean.slice(0, MAX_TOOL_CHARS)}\n… (${clean.length - MAX_TOOL_CHARS} more characters omitted)`;
}

function render(entries, sessionId, lastAssistantMessage) {
  const results = new Map();
  for (const entry of entries) {
    if (entry.type !== 'user' || !Array.isArray(entry.message?.content)) continue;
    for (const block of entry.message.content) {
      if (block.type === 'tool_result') results.set(block.tool_use_id, block);
    }
  }

  const sections = [];
  let speaker = null;
  let lastAssistantText = '';

  const add = (who, timestamp, body) => {
    if (who !== speaker) {
      const { date, time } = localTime(timestamp);
      sections.push(`## ${who} · ${date} ${time}`);
      speaker = who;
    }
    sections.push(body);
  };

  const addUserText = (text, entry) => {
    const clean = withoutReminders(text);
    if (!clean) return;
    // Background-task and app notifications also arrive as "user" messages.
    const automated = entry.origin?.kind && entry.origin.kind !== 'human';
    add(automated ? 'System event' : 'User', entry.timestamp, redact(clean));
  };

  for (const entry of entries) {
    if (entry.isSidechain || entry.isMeta || entry.isCompactSummary) continue;

    // Messages typed while the agent was still working are stored as attachments.
    if (entry.type === 'attachment' && entry.attachment?.type === 'queued_command') {
      addUserText(textOf(entry.attachment.prompt), { ...entry, origin: entry.attachment.origin });
      continue;
    }

    const content = entry.message?.content;
    if (entry.type === 'user') {
      if (typeof content === 'string') addUserText(content, entry);
      else for (const b of content ?? []) if (b.type === 'text') addUserText(b.text, entry);
    } else if (entry.type === 'assistant' && Array.isArray(content)) {
      for (const block of content) {
        if (block.type === 'text' && block.text.trim()) {
          lastAssistantText = block.text.trim();
          add('Assistant', entry.timestamp, redact(lastAssistantText));
        } else if (block.type === 'tool_use') {
          const result = results.get(block.id);
          const parts = [
            `<details>\n<summary>Tool: ${block.name}${result?.is_error ? ' (error)' : ''}</summary>`,
            codeBlock(toolText(JSON.stringify(block.input, null, 2), block.name), 'json'),
          ];
          const output = result ? textOf(result.content).trim() : '';
          if (output) parts.push('Result:', codeBlock(toolText(output, block.name)));
          parts.push('</details>');
          add('Assistant', entry.timestamp, parts.join('\n\n'));
        }
      }
    }
  }

  // The final message may not have reached the transcript yet when Stop fires.
  const finalText = lastAssistantMessage?.trim();
  if (finalText && finalText !== lastAssistantText) {
    add('Assistant', new Date().toISOString(), redact(finalText));
  }

  const { date, time } = localTime(entries.find((e) => e.timestamp).timestamp);
  const title = entries.findLast((e) => e.type === 'custom-title')?.customTitle;
  const header = [
    `# ${redact(title || 'Agent session')}`,
    `- Started: ${date} ${time}\n- Session: \`${sessionId}\``,
  ];
  return {
    fileName: `${date}_${time.replace(':', '')}_${sessionId.slice(0, 8)}.md`,
    markdown: `${[...header, ...sections].join('\n\n')}\n`,
    hasUserPrompt: sections.some((s) => s.startsWith('## User')),
  };
}

const manualPath = process.argv[2];
const input = manualPath ? { transcript_path: manualPath } : JSON.parse(readFileSync(0, 'utf8'));
const sessionId = input.session_id ?? basename(input.transcript_path, '.jsonl');
const entries = readFileSync(input.transcript_path, 'utf8')
  .split('\n')
  .flatMap((line) => {
    try {
      return [JSON.parse(line)];
    } catch {
      return []; // blank line, or one still being written
    }
  });

if (entries.some((e) => e.timestamp)) {
  const log = render(entries, sessionId, input.last_assistant_message);
  if (log.hasUserPrompt) {
    mkdirSync(OUTPUT_DIR, { recursive: true });
    writeFileSync(join(OUTPUT_DIR, log.fileName), log.markdown);
  }
}
