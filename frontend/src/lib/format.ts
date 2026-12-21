const euros = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' })

export const formatPrice = (cents: number) => euros.format(cents / 100)

export const formatNumber = (value: number) => value.toLocaleString('en-IE')

export const formatDate = (isoDate: string) =>
  new Date(isoDate).toLocaleDateString('en-IE', { dateStyle: 'long', timeZone: 'UTC' })
