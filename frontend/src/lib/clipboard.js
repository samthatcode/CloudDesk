/**
 * navigator.clipboard only exists in a secure context (HTTPS or localhost) — on a plain
 * http://*.test tenant subdomain it's undefined, so writeText() throws before ever trying.
 * Falls back to the legacy execCommand('copy') trick (a hidden, selected textarea) in that case.
 */
export async function copyToClipboard(text) {
  if (navigator.clipboard) {
    await navigator.clipboard.writeText(text)
    return
  }

  const textarea = document.createElement('textarea')
  textarea.value = text
  textarea.style.position = 'fixed'
  textarea.style.opacity = '0'
  document.body.appendChild(textarea)
  textarea.focus()
  textarea.select()

  try {
    document.execCommand('copy')
  } finally {
    document.body.removeChild(textarea)
  }
}
