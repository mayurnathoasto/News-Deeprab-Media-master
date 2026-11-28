'use client';
import { useEffect } from 'react';

const GoogleTranslate = () => {
  useEffect(() => {
    if (typeof window === 'undefined') return;

    // Define the init function for Google Translate
    window.googleTranslateElementInit = function () {
      try {
        if (window.google && window.google.translate) {
          new window.google.translate.TranslateElement(
            {
              pageLanguage: 'auto',
              includedLanguages: 'en,hi,gu,mr,bn,pa,ta,te,kn,ml,ur,es,fr,de,ar',
              autoDisplay: false,
            },
            'google_translate_element'
          );

          // Only translate when the reader explicitly picked a non-English language.
          // Forcing 'en' by default machine-translated Hindi articles into English.
          setTimeout(() => {
            const savedLang = localStorage.getItem('selected_website_language');
            if (savedLang && savedLang !== 'en') {
              applyTranslation(savedLang);
            }
          }, 300);
        }
      } catch (err) {
        console.error('Google Translate init error:', err);
      }
    };

    // Helper to apply translation to combo
    window.applyGoogleTranslateCode = function (targetCode) {
      applyTranslation(targetCode);
    };

    function applyTranslation(targetCode) {
      const select = document.querySelector('.goog-te-combo');
      if (select) {
        if (select.value !== targetCode) {
          select.value = targetCode;
          select.dispatchEvent(new Event('change'));
        }
      } else {
        // Retry a few times if combo is still rendering
        let attempts = 0;
        const interval = setInterval(() => {
          attempts++;
          const combo = document.querySelector('.goog-te-combo');
          if (combo) {
            combo.value = targetCode;
            combo.dispatchEvent(new Event('change'));
            clearInterval(interval);
          } else if (attempts > 20) {
            clearInterval(interval);
          }
        }, 150);
      }
    }

    // Set cookie on startup so Google Translate loads with target language.
    // With no explicit choice (or English) clear it so original content is shown as authored.
    const currentLang = localStorage.getItem('selected_website_language');
    const hostname = window.location.hostname;
    const isLocal = hostname === 'localhost' || hostname === '127.0.0.1';
    if (currentLang && currentLang !== 'en') {
      document.cookie = `googtrans=/auto/${currentLang}; path=/;`;
      if (!isLocal) {
        document.cookie = `googtrans=/auto/${currentLang}; path=/; domain=.${hostname};`;
      }
    } else {
      const expired = 'expires=Thu, 01 Jan 1970 00:00:00 UTC';
      document.cookie = `googtrans=; path=/; ${expired};`;
      if (!isLocal) {
        document.cookie = `googtrans=; path=/; domain=.${hostname}; ${expired};`;
        document.cookie = `googtrans=; path=/; domain=${hostname}; ${expired};`;
      }
    }

    // Inject Google Translate script if not already present
    if (!document.getElementById('google-translate-script')) {
      const script = document.createElement('script');
      script.id = 'google-translate-script';
      script.type = 'text/javascript';
      script.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
      script.async = true;
      document.body.appendChild(script);
    } else if (window.google && window.google.translate) {
      window.googleTranslateElementInit();
    }
  }, []);

  return <div id="google_translate_element"></div>;
};

export default GoogleTranslate;
