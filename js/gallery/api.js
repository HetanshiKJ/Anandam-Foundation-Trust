// Talks to api/gallery-admin.php.
const meta = document.querySelector('meta[name="csrf-token"]');
const URL_ = 'api/gallery-admin.php';

/** Gets a fresh token, e.g. after logging in again in another tab. */
export async function refreshToken() {
  const res = await fetch(`${URL_}?action=token`);
  if (res.ok) meta.content = (await res.json()).token;
}

export const csrf = () => meta.content;

export async function api(data, retried = false) {
  const body = new FormData();
  for (const [key, value] of Object.entries(data)) {
    if (Array.isArray(value)) value.forEach((v) => body.append(`${key}[]`, v));
    else body.append(key, value);
  }
  const res = await fetch(URL_, { method: 'POST', body, headers: { 'X-CSRF-Token': csrf() } });
  const json = await res.json().catch(() => ({}));
  if (res.status === 403 && !retried) {
    await refreshToken();
    return api(data, true);
  }
  if (!res.ok) {
    throw new Error(res.status === 401
      ? 'Your session has ended. Log in again in a new tab, then retry.'
      : json.error || 'Something went wrong. Please try again.');
  }
  return json;
}
