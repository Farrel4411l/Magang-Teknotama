// ====================================================================
// CONFIG.JS - Konfigurasi Supabase Client untuk Tekno Chess Online
// TeknoGame Portal - PT Teknotama Prakarsa Mulia
// ====================================================================

(function() {
  'use strict';

  const DEFAULT_SUPABASE_URL = 'https://vblubapxyalrimirwcdi.supabase.co';
  const DEFAULT_SUPABASE_ANON_KEY = 'sb_publishable_GKrh1MtY42a25ziu_2i7UQ_x_BE5z-b';

  function getUrlParam(key) {
    try {
      const params = new URLSearchParams(window.location.search);
      return params.get(key) || '';
    } catch (e) {
      return '';
    }
  }

  function getSupabaseConfig() {
    const urlFromParam = getUrlParam('supabase_url');
    const keyFromParam = getUrlParam('supabase_key');
    if (urlFromParam && keyFromParam) {
      return { url: urlFromParam, anonKey: keyFromParam };
    }

    if (window.NEXT_PUBLIC_SUPABASE_URL && window.NEXT_PUBLIC_SUPABASE_ANON_KEY) {
      return {
        url: window.NEXT_PUBLIC_SUPABASE_URL,
        anonKey: window.NEXT_PUBLIC_SUPABASE_ANON_KEY
      };
    }

    return {
      url: DEFAULT_SUPABASE_URL,
      anonKey: DEFAULT_SUPABASE_ANON_KEY
    };
  }

  function isSupabaseConfigured() {
    const cfg = getSupabaseConfig();
    return Boolean(cfg.url && cfg.anonKey && cfg.url.startsWith('http') && cfg.anonKey.length > 20);
  }

  window.TeknoChessConfig = {
    getSupabaseConfig,
    isSupabaseConfigured
  };
})();
