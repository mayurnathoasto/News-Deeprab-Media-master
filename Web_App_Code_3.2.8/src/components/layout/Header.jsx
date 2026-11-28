'use client'

import { useEffect, useRef, useState } from 'react'
import dynamic from 'next/dynamic'
import Link from 'next/link'
import { usePathname } from 'next/navigation'
import { useSelector } from 'react-redux'
import { FiChevronDown, FiMenu, FiX } from 'react-icons/fi'
import { categoriesSelector } from '../store/reducers/CategoriesReducer'
import { settingsSelector } from '../store/reducers/settingsReducer'
import { checkNewsDataSelector } from '../store/reducers/CheckNewsDataReducer'
import { themeSelector } from '../store/reducers/CheckThemeReducer'
import { currentLangCode, defaultLanguageCode } from '@/utils/helpers'
import { STATE_NEWS_SLUG, WORLD_SLUG } from '@/utils/categorySlugs'

const SearchModal = dynamic(() => import('../search/SearchModal'), { ssr: false })
const LiveMarketTicker = dynamic(() => import('../commonComponents/LiveMarketTicker'), { ssr: false })

// Proper Hindi navigation labels. Without them Google Translate rewrote the English
// labels on /hi with mistakes (e.g. "Live" -> "रहना", i.e. "to reside").
const HI_LABELS = {
  'Home': 'होम',
  'Live News': 'लाइव न्यूज़',
  'Breaking News': 'ब्रेकिंग न्यूज़',
  'Videos': 'वीडियो',
  'RSS Feed': 'आरएसएस फ़ीड',
  'eNews': 'ई-पेपर',
  'More Pages': 'और पेज',
  'Live': 'लाइव',
  'About Us': 'हमारे बारे में',
  'Contact Us': 'संपर्क करें',
  'Subscribe to Us': 'सब्सक्राइब करें',
  'Categories': 'श्रेणियां',
  'In The News': 'खबरों में',
  'All': 'सभी',
}

const Header = () => {
  const [drawerOpen, setDrawerOpen] = useState(false)
  const [statesOpen, setStatesOpen] = useState(false)
  const navRef = useRef(null)
  const pathname = usePathname()
  const categories = useSelector(categoriesSelector)
  const settingsData = useSelector(settingsSelector)
  const checkNewsData = useSelector(checkNewsDataSelector)
  const darkThemeMode = useSelector(themeSelector)
  const langCode = currentLangCode() || defaultLanguageCode() || 'en'
  const isHindi = langCode === 'hi'
  const label = (text) => (isHindi ? HI_LABELS[text] || text : text)
  // Our own Hindi labels must not be re-translated by Google Translate.
  const keepLabels = isHindi ? { translate: 'no', lang: 'hi' } : {}

  const darkLogo = settingsData?.data?.web_setting?.dark_header_logo
  const lightLogo = settingsData?.data?.web_setting?.light_header_logo

  const cleanLogoUrl = (url, fallback) => {
    if (!url) return fallback
    if (url.startsWith('http://') || url.startsWith('https://')) {
      try {
        const parsed = new URL(url)
        return parsed.pathname
      } catch (e) {
        return url
      }
    }
    return url
  }

  const darkLogoPath = cleanLogoUrl(darkLogo, '/storage/logos/deeprab-logo-dark.svg')
  const lightLogoPath = cleanLogoUrl(lightLogo, '/storage/logos/deeprab-logo.svg')
  // Brand row and sticky nav logo box both have dark (#323c48) background
  const brandLogoUrl = darkLogoPath
  // Drawer has var(--body-color) background (light in light mode, dark in dark mode)
  const drawerLogoUrl = darkThemeMode ? darkLogoPath : lightLogoPath

  const showLiveNews =
    settingsData?.data?.live_streaming_mode === '1' &&
    checkNewsData?.data?.isLiveNewsData
  const showBreakingNews =
    settingsData?.data?.breaking_news_mode === '1' &&
    checkNewsData?.data?.isBreakingNewsData
  const showRss = settingsData?.data?.rss_feed_mode === '1'

  // CR #08 / #09: dedicated World and State-Wise tabs, backed by the "world" and
  // "state-news" categories (names come from the admin panel, so Hindi shows Hindi).
  const worldCategory = (categories || []).find((c) => c?.slug === WORLD_SLUG)
  const stateCategory = (categories || []).find((c) => c?.slug === STATE_NEWS_SLUG)
  const stateSubcategories = stateCategory?.sub_categories || []
  const stateHref = `/${langCode}/categories-news/${STATE_NEWS_SLUG}`
  const stateSubHref = (slug) => `/${langCode}/categories-news/sub-category/${slug}`
  const isStateActive =
    pathname === stateHref || stateSubcategories.some((s) => pathname === stateSubHref(s.slug))

  const mainLinks = [
    { label: label('Home'), href: `/${langCode}` },
    { label: worldCategory?.category_name || 'World News', href: `/${langCode}/categories-news/${WORLD_SLUG}` },
    { label: stateCategory?.category_name || 'State News', href: stateHref, menu: 'states' },
    showLiveNews && { label: label('Live News'), href: `/${langCode}/live-news` },
    showBreakingNews && { label: label('Breaking News'), href: `/${langCode}/all-breaking-news` },
    { label: label('Videos'), href: `/${langCode}/video-news` },
    showRss && { label: label('RSS Feed'), href: `/${langCode}/rss-feed` },
    { label: label('eNews'), href: `/${langCode}/enews` }
  ].filter(Boolean)

  useEffect(() => {
    setDrawerOpen(false)
    setStatesOpen(false)
  }, [pathname])

  useEffect(() => {
    if (!statesOpen) return undefined
    const closeOnOutsideClick = (event) => {
      if (navRef.current && !navRef.current.contains(event.target)) {
        setStatesOpen(false)
      }
    }
    document.addEventListener('mousedown', closeOnOutsideClick)
    return () => document.removeEventListener('mousedown', closeOnOutsideClick)
  }, [statesOpen])

  useEffect(() => {
    document.body.style.overflow = drawerOpen ? 'hidden' : ''
    return () => {
      document.body.style.overflow = ''
    }
  }, [drawerOpen])

  useEffect(() => {
    const closeOnEscape = (event) => {
      if (event.key === 'Escape') {
        setDrawerOpen(false)
        setStatesOpen(false)
      }
    }
    window.addEventListener('keydown', closeOnEscape)
    return () => window.removeEventListener('keydown', closeOnEscape)
  }, [])

  return (
    <>
      <div className="iq-brand-row">
        <div className="container iq-brand-inner">
          <Link href={`/${langCode}`} aria-label="IQ News home">
            <img src={brandLogoUrl} alt="IQ News" className="max-h-[60px] object-contain" />
          </Link>
        </div>
      </div>

      <nav className={statesOpen ? 'iq-main-nav iq-states-open' : 'iq-main-nav'} aria-label="Primary navigation" ref={navRef} {...keepLabels}>
        <div className="container iq-main-nav-inner">
          <Link href={`/${langCode}`} className="iq-sticky-logo" aria-label="IQ News home">
            <img src={brandLogoUrl} alt="IQ News" className="max-h-[32px] object-contain" />
          </Link>

          <div className="iq-main-links">
            {mainLinks.map((item) => item.menu === 'states' ? (
              <button
                type="button"
                key={item.label}
                className={isStateActive ? 'active' : ''}
                aria-expanded={statesOpen}
                aria-controls="iq-states-panel"
                onClick={() => setStatesOpen((open) => !open)}
              >
                {item.label} <FiChevronDown aria-hidden="true" className={statesOpen ? 'rotate-180 transition-transform' : 'transition-transform'} />
              </button>
            ) : (
              <Link href={item.href} key={item.label} className={pathname === item.href ? 'active' : ''}>
                {item.label}
              </Link>
            ))}
            <button type="button" onClick={() => setDrawerOpen(true)}>
              {label('More Pages')} <FiChevronDown aria-hidden="true" />
            </button>
          </div>

          <div className="iq-nav-actions">
            <Link href={`/${langCode}/live-news`} className="iq-live-action" translate="no">{label('Live')}</Link>
            <SearchModal />
            <button type="button" className="iq-menu-button" aria-label="Open navigation menu" onClick={() => setDrawerOpen(true)}>
              <FiMenu aria-hidden="true" />
            </button>
          </div>
        </div>

        {statesOpen && (
          <div id="iq-states-panel" className="iq-states-panel" role="region" aria-label="State-wise news">
            <div className="container iq-states-panel-inner">
              <Link href={stateHref} className="iq-states-all">
                {label('All')} {stateCategory?.category_name || 'State News'}
              </Link>
              {stateSubcategories.map((state) => (
                <Link
                  key={state.id}
                  href={stateSubHref(state.slug)}
                  className={pathname === stateSubHref(state.slug) ? 'active' : ''}
                >
                  {state.subcategory_name}
                </Link>
              ))}
            </div>
          </div>
        )}
      </nav>

      <div className="iq-category-nav" aria-label="News categories" {...keepLabels}>
        <div className="container iq-category-nav-inner">
          <span>{label('In The News')}</span>
          {(categories || []).map((category) => (
            <Link
              key={category.id}
              href={`/${langCode}/categories-news/${category.slug}`}
              className={pathname === `/${langCode}/categories-news/${category.slug}` ? 'active' : ''}
            >
              {category.category_name}
            </Link>
          ))}
        </div>
      </div>

      <LiveMarketTicker />

      <div className={drawerOpen ? 'iq-drawer-overlay open' : 'iq-drawer-overlay'} onClick={() => setDrawerOpen(false)} aria-hidden={!drawerOpen} />
      <aside className={drawerOpen ? 'iq-nav-drawer open' : 'iq-nav-drawer'} aria-label="All navigation" {...keepLabels}>
        <div className="iq-drawer-header">
          <img src={drawerLogoUrl} alt="IQ News" className="max-h-[50px] object-contain" />
          <button type="button" onClick={() => setDrawerOpen(false)} aria-label="Close navigation menu"><FiX aria-hidden="true" /></button>
        </div>

        <div className="iq-drawer-content">
          <div className="iq-drawer-main-links">
            {mainLinks.map((item) => <Link href={item.href} key={`drawer-${item.label}`}>{item.label}</Link>)}
            <Link href={`/${langCode}/about-us`}>{label('About Us')}</Link>
            <Link href={`/${langCode}/contact-us`}>{label('Contact Us')}</Link>
            <Link href={`/${langCode}/subscription-plans`}>{label('Subscribe to Us')}</Link>
          </div>

          <div className="iq-drawer-categories">
            <h2>{label('Categories')}</h2>
            {(categories || []).map((category) => (
              <div className="iq-drawer-category" key={`drawer-category-${category.id}`}>
                <Link href={`/${langCode}/categories-news/${category.slug}`}>{category.category_name}</Link>
                {category.sub_categories?.length > 0 && (
                  <div>
                    {category.sub_categories.map((subcategory) => (
                      <Link href={`/${langCode}/categories-news/sub-category/${subcategory.slug}`} key={subcategory.id}>
                        {subcategory.subcategory_name}
                      </Link>
                    ))}
                  </div>
                )}
              </div>
            ))}
          </div>
        </div>
      </aside>
    </>
  )
}

export default Header
