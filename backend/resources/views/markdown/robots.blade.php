# Everybody is welcome, including AI search: OAI-SearchBot, Claude-SearchBot, PerplexityBot.
# The API stays open too, because Google needs it to display the pages.
User-agent: *
# Endless combinations of the same products.
Disallow: /*?*search=
Disallow: /*?*sort=
Disallow: /*?*platform=
Disallow: /*?*region=
Disallow: /*?*genre=
Disallow: /*?*price_min=
Disallow: /*?*price_max=
Allow: /api/

Sitemap: {!! $url !!}/sitemap.xml
