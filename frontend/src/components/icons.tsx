type Props = { size?: number }

const stroke = {
  viewBox: '0 0 24 24',
  fill: 'none',
  stroke: 'currentColor',
  strokeWidth: 1.8,
  'aria-hidden': true,
} as const

export const SearchIcon = ({ size = 26 }: Props) => (
  <svg {...stroke} width={size} height={size}>
    <circle cx="10.5" cy="10.5" r="7" />
    <path d="m16 16 6 6" />
  </svg>
)

export const GlobeIcon = ({ size = 34 }: Props) => (
  <svg {...stroke} width={size} height={size}>
    <circle cx="12" cy="12" r="9.5" />
    <path d="M2.5 12h19M12 2.5c6 6 6 13 0 19-6-6-6-13 0-19Z" />
  </svg>
)

export const KeyIcon = ({ size = 34 }: Props) => (
  <svg {...stroke} width={size} height={size}>
    <circle cx="7.5" cy="16.5" r="4.5" />
    <path d="M11 13 21 3M17 7l3 3M14 10l2 2" />
  </svg>
)

export const GamepadIcon = ({ size = 34 }: Props) => (
  <svg {...stroke} width={size} height={size}>
    <path d="M7 6h10c3 0 4.500 5 4.500 9.500 0 4-3 3.500-5 .5h-9c-2 3-5 3.500-5-.5C2.500 11 4 6 7 6Z" />
    <path d="M8 9v4M6 11h4M15.500 11h.01M18 11h.01" />
  </svg>
)

export const CartIcon = ({ size = 26 }: Props) => (
  <svg {...stroke} width={size} height={size}>
    <path d="M2 4h3l3 11h10l3-8H6" />
    <circle cx="9.5" cy="19.5" r="1.5" />
    <circle cx="16.5" cy="19.5" r="1.5" />
  </svg>
)
