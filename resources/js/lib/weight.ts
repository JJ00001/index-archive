export function weight(fraction: string) {
  const percent = Number(fraction) * 100
  return percent > 0 && percent < 0.0001 ? '<0.0001%' : percent.toFixed(4) + '%'
}
