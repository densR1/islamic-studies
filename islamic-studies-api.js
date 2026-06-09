// ============================================================
// islamic-studies-api.js — Helper untuk memanggil PHP API
// Sertakan di semua halaman HTML: <script src="islamic-studies-api.js">
// ============================================================

// ── Konfigurasi path (sesuaikan jika subfolder berbeda) ──────
const BASE_URL   = '/islamic-studies'
const URL_LOGIN     = BASE_URL + '/islamic-studies-login.html'
const URL_GURU      = BASE_URL + '/islamic-studies-guru.html'
const URL_SUPERVISOR= BASE_URL + '/islamic-studies-admin.html'

const API = {

  // ── Helper fetch ───────────────────────────────────────────
  // Auth memakai cookie sesi httpOnly (SameSite=Strict). Token tidak
  // pernah disimpan di JS, jadi tidak bisa dicuri lewat XSS.
  async _fetch(url, options = {}) {
    const res = await fetch(url, {
      credentials: 'include',
      headers: {
        'Content-Type': 'application/json',
        ...(options.headers || {})
      },
      ...options,
    })

    if (res.status === 401 || res.status === 403) {
      sessionStorage.removeItem('is_user')
      window.location.href = URL_LOGIN
      return
    }

    const data = await res.json()
    if (!res.ok) throw new Error(data.error || 'Terjadi kesalahan')
    return data
  },

  // ── AUTH ───────────────────────────────────────────────────
  async login(email, password) {
    const data = await this._fetch('api/auth.php?action=login', {
      method: 'POST',
      body: JSON.stringify({ email, password })
    })
    // Token tidak disimpan di JS — sesi dijaga lewat cookie httpOnly.
    sessionStorage.setItem('is_user', JSON.stringify(data.user))
    return data.user
  },

  async logout() {
    try { await this._fetch('api/auth.php?action=logout', { method: 'POST' }) } catch {}
    sessionStorage.clear()
    window.location.href = URL_LOGIN
  },

  async me() {
    return await this._fetch('api/auth.php?action=me')
  },

  getUser() {
    try { return JSON.parse(sessionStorage.getItem('is_user') || 'null') }
    catch { return null }
  },

  // ── USERS (supervisor) ─────────────────────────────────────
  async getGuru()              { return await this._fetch('api/users.php?role=guru') },
  async getAllUsers()           { return await this._fetch('api/users.php') },
  async getUserById(id)        { return await this._fetch(`api/users.php?id=${id}`) },
  async createUser(data)       { return await this._fetch('api/users.php', { method:'POST', body:JSON.stringify(data) }) },
  async updateUser(id, data)   { return await this._fetch(`api/users.php?id=${id}`, { method:'PUT', body:JSON.stringify(data) }) },
  async nonaktifkanGuru(id)    { return await this._fetch(`api/users.php?id=${id}`, { method:'DELETE' }) },

  // ── RENCANA PEMBELAJARAN ───────────────────────────────────
  async getRP()                { return await this._fetch('api/data.php?tabel=rencana_pembelajaran') },
  async tambahRP(data)         { return await this._fetch('api/data.php?tabel=rencana_pembelajaran', { method:'POST', body:JSON.stringify(data) }) },
  async updateRP(id, data)     { return await this._fetch(`api/data.php?tabel=rencana_pembelajaran&id=${id}`, { method:'PUT', body:JSON.stringify(data) }) },
  async hapusRP(id)            { return await this._fetch(`api/data.php?tabel=rencana_pembelajaran&id=${id}`, { method:'DELETE' }) },

  // ── JURNAL MENGAJAR ────────────────────────────────────────
  async getJurnal()            { return await this._fetch('api/data.php?tabel=jurnal_mengajar') },
  async tambahJurnal(data)     { return await this._fetch('api/data.php?tabel=jurnal_mengajar', { method:'POST', body:JSON.stringify(data) }) },
  async updateJurnal(id, data) { return await this._fetch(`api/data.php?tabel=jurnal_mengajar&id=${id}`, { method:'PUT', body:JSON.stringify(data) }) },
  async hapusJurnal(id)        { return await this._fetch(`api/data.php?tabel=jurnal_mengajar&id=${id}`, { method:'DELETE' }) },

  // ── NILAI SISWA ────────────────────────────────────────────
  async getNilai()             { return await this._fetch('api/data.php?tabel=nilai_siswa') },
  async tambahNilai(data)      { return await this._fetch('api/data.php?tabel=nilai_siswa', { method:'POST', body:JSON.stringify(data) }) },
  async updateNilai(id, data)  { return await this._fetch(`api/data.php?tabel=nilai_siswa&id=${id}`, { method:'PUT', body:JSON.stringify(data) }) },
  async hapusNilai(id)         { return await this._fetch(`api/data.php?tabel=nilai_siswa&id=${id}`, { method:'DELETE' }) },

  // ── OBSERVASI ──────────────────────────────────────────────
  async getObservasi()             { return await this._fetch('api/observasi.php?action=observasi') },
  async simpanObservasi(data)      { return await this._fetch('api/observasi.php?action=observasi', { method:'POST', body:JSON.stringify(data) }) },
  async updateObservasi(id, data)  { return await this._fetch(`api/observasi.php?action=observasi&id=${id}`, { method:'PUT', body:JSON.stringify(data) }) },
  async hapusObservasi(id)         { return await this._fetch(`api/observasi.php?action=observasi&id=${id}`, { method:'DELETE' }) },

  // ── ASPEK OBSERVASI ────────────────────────────────────────
  async getAspek()             { return await this._fetch('api/observasi.php?action=aspek') },
  async simpanSemuaAspek(arr)  { return await this._fetch('api/observasi.php?action=aspek', { method:'POST', body:JSON.stringify(arr) }) },
  async hapusAspek(id)         { return await this._fetch(`api/observasi.php?action=aspek&id=${id}`, { method:'DELETE' }) },
}

// ── Guard: cek session di semua halaman kecuali login ────────
;(async () => {
  if (window.location.pathname.includes('islamic-studies-login')) return

  const cached = API.getUser()
  if (!cached) {
    window.location.href = URL_LOGIN
    return
  }

  try {
    const user = await API.me()
    sessionStorage.setItem('is_user', JSON.stringify(user))

    const isAdminPage = window.location.pathname.includes('islamic-studies-admin')
    const isGuruPage  = window.location.pathname.includes('islamic-studies-guru')
    if (isAdminPage && user.role !== 'supervisor') window.location.href = URL_GURU
    if (isGuruPage  && user.role !== 'guru')       window.location.href = URL_SUPERVISOR
  } catch {
    sessionStorage.clear()
    window.location.href = URL_LOGIN
  }
})()
