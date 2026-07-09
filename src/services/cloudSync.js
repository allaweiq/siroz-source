const API_BASE = (import.meta.env.VITE_API_BASE || '').trim();
const API_KEY = (import.meta.env.VITE_API_KEY || '').trim();
const PROJECT_KEY = (import.meta.env.VITE_PROJECT_KEY || '').trim();

function ensureConfig() {
  if (!API_BASE || !API_KEY || !PROJECT_KEY) {
    throw new Error('API_CONFIG_MISSING');
  }
}

async function request(path, options = {}) {
  ensureConfig();
  const base = API_BASE.replace(/\/$/, '');
  const url = `${base}${path}`;
  const res = await fetch(url, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      'X-API-Key': API_KEY,
      'X-Project-Key': PROJECT_KEY,
      ...(options.headers || {}),
    },
  });

  const data = await res.json().catch(() => ({}));
  if (!res.ok || !data.ok) {
    throw new Error(data.message || 'API_REQUEST_FAILED');
  }
  return data;
}

export function cloudSyncReady() {
  return Boolean(API_BASE && API_KEY && PROJECT_KEY);
}

export async function pullCloudState() {
  const data = await request('/sync/pull', { method: 'GET' });
  return {
    payload: data.data,
    updatedAt: data.updatedAt,
  };
}

export async function pushCloudState(payload) {
  const data = await request('/sync/push', {
    method: 'POST',
    body: JSON.stringify({ data: payload }),
  });
  return {
    updatedAt: data.updatedAt,
    checksum: data.checksum,
  };
}
