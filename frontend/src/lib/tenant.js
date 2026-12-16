/**
 * Every organization lives at its own subdomain of the current central domain
 * ({slug}.<central domain>) — this builds that URL by swapping the current host's
 * first label for the target slug, so it works under any central domain/port without
 * hardcoding one.
 */
export function buildTenantUrl(slug) {
  const { protocol, host } = window.location
  return `${protocol}//${host.replace(/^[^.]+/, slug)}/`
}
