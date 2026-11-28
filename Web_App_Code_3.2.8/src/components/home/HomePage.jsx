'use client'

import { useEffect, useMemo, useState } from 'react'
import Link from 'next/link'
import { useSelector } from 'react-redux'
import {
  getBreaingNewsApi,
  getNewsApi,
  getVideoNewsApi,
  getWebStoriesApi
} from '@/utils/api/api'
import { currentLanguageSelector } from '../store/reducers/languageReducer'
import { categoriesSelector } from '../store/reducers/CategoriesReducer'
import { settingsSelector } from '../store/reducers/settingsReducer'
import Layout from '../layout/Layout'
import { WORLD_SLUG } from '@/utils/categorySlugs'
import { EDITIONS, setEdition, useEdition } from '@/utils/edition'
import Loader from '../commonComponents/Loader'
import NoDataFound from '../commonComponents/NoDataFound'
import WebStoriesRail from '../webStories/WebStoriesRail'
import {
  CategoryEditorialSection,
  CityNewsSection,
  ExclusiveSection,
  LeadNewsSection,
  LifestyleSection,
  MoreStoriesSection,
  MultiColumnNewsSection,
  TrendingSection,
  VideoNewsSection,
  articleHref
} from './EditorialSections'

const extractItems = (response) => response?.value?.data?.data?.data || []

const uniqueItems = (items) =>
  Array.from(
    new Map(
      items
        .filter(Boolean)
        .map((item) => [`${item.source_type || 'news'}-${item.id}-${item.slug}`, item])
    ).values()
  )

const BreakingTicker = ({ items, langCode }) => {
  if (!items?.length) return null

  return (
    <div className="iq-breaking-strip" aria-label="Breaking news">
      <div className="container iq-breaking-inner">
        <strong><i aria-hidden="true" /> Breaking</strong>
        <div className="iq-breaking-links">
          <div className="iq-breaking-track">
            {[...items.slice(0, 6), ...items.slice(0, 6)].map((item, index) => (
              <Link
                href={articleHref(item, langCode, 'breaking')}
                key={`breaking-${item.id}-${index}`}
                aria-hidden={index >= Math.min(6, items.length) ? 'true' : undefined}
                tabIndex={index >= Math.min(6, items.length) ? -1 : undefined}
              >
                {item.title}
              </Link>
            ))}
          </div>
        </div>
      </div>
    </div>
  )
}

const HomePage = () => {
  const [loading, setLoading] = useState(true)
  const [allNews, setAllNews] = useState([])
  const [worldNews, setWorldNews] = useState([])
  const edition = useEdition()
  const [breakingNews, setBreakingNews] = useState([])
  const [videos, setVideos] = useState([])
  const [webStories, setWebStories] = useState([])

  const currentLanguage = useSelector(currentLanguageSelector)
  const categories = useSelector(categoriesSelector)
  const settingsData = useSelector(settingsSelector)
  const adsenseUrl = settingsData?.data?.web_setting?.google_adsense

  useEffect(() => {
    if (!currentLanguage?.code) return

    const fetchHomepageData = async () => {
      setLoading(true)
      const language_code = currentLanguage.code

      const responses = await Promise.allSettled([
        getNewsApi.getNews({ offset: 0, limit: 100, language_code }),
        getBreaingNewsApi.getBreakingNews({ offset: 0, limit: 20, language_code }),
        getVideoNewsApi.getVideoNews({ offset: 0, limit: 20, language_code }),
        getWebStoriesApi.getWebStories({ offset: 0, limit: 12, language_code }),
        // Global edition + Trending (World): a dedicated query so World stories are
        // not crowded out of the general feed's first 100 items.
        getNewsApi.getNews({ offset: 0, limit: 100, language_code, category_slug: WORLD_SLUG })
      ])

      setAllNews(extractItems(responses[0]))
      setBreakingNews(extractItems(responses[1]))
      setVideos(extractItems(responses[2]))
      setWebStories(extractItems(responses[3]))
      setWorldNews(extractItems(responses[4]))
      setLoading(false)
    }

    fetchHomepageData()
  }, [currentLanguage?.code])

  // CR #03: the header Edition selector decides which stories feed the home page.
  const worldCategoryId = Number(categories?.find((category) => category.slug === WORLD_SLUG)?.id) || 0
  const isWorldStory = (item) =>
    worldCategoryId > 0 && Number(item?.category_id || item?.category?.id) === worldCategoryId
  const localNews = useMemo(() => allNews.filter((item) => !isWorldStory(item)), [allNews, worldCategoryId])
  const news = edition === 'GL' ? worldNews : localNews

  const categoryNewsMap = useMemo(
    () =>
      news.reduce((grouped, item) => {
        const categoryId = Number(item?.category_id || item?.category?.id)
        if (!categoryId) return grouped
        grouped[categoryId] = [...(grouped[categoryId] || []), item]
        return grouped
      }, {}),
    [news]
  )

  const subcategoryNewsMap = useMemo(
    () =>
      news.reduce((grouped, item) => {
        const subcategoryId = Number(item?.subcategory_id || item?.sub_category?.id)
        if (!subcategoryId) return grouped
        grouped[subcategoryId] = [...(grouped[subcategoryId] || []), item]
        return grouped
      }, {}),
    [news]
  )

  const getCategory = (slug, fallbackIndex = 0) =>
    categories?.find((category) => category.slug === slug) || categories?.[fallbackIndex]

  const getCategoryItems = (slug, fallbackIndex = 0) => {
    const category = getCategory(slug, fallbackIndex)
    return categoryNewsMap[category?.id] || []
  }

  const lifestyleGroups = useMemo(() => {
    const requestedNames = ['Health+', 'Style', 'Relationships', 'Beauty', 'Parenting', 'Food']
    const subcategories = (categories || []).flatMap((category) =>
      (category.sub_categories || []).map((subcategory) => ({
        ...subcategory,
        categorySlug: category.slug
      }))
    )
    const healthFallback = categoryNewsMap[getCategory('health', 4)?.id] || []
    const entertainmentFallback = categoryNewsMap[getCategory('entertainment', 5)?.id] || []
    const fallbacks = [
      healthFallback,
      entertainmentFallback,
      entertainmentFallback.slice().reverse(),
      healthFallback.slice().reverse(),
      [...healthFallback.slice(1), ...entertainmentFallback],
      [...entertainmentFallback.slice(1), ...healthFallback]
    ]

    return requestedNames.map((name, index) => {
      const subcategory = subcategories.find(
        (item) => item.subcategory_name?.toLowerCase() === name.toLowerCase()
      )
      return {
        title: name,
        items: subcategory ? subcategoryNewsMap[subcategory.id] || fallbacks[index] : fallbacks[index],
        href: subcategory
          ? `/${currentLanguage?.code}/categories-news/sub-category/${subcategory.slug}`
          : `/${currentLanguage?.code}/categories-news/${index % 2 ? 'entertainment' : 'health'}`
      }
    })
  }, [categories, categoryNewsMap, subcategoryNewsMap, currentLanguage?.code])

  // CR #10: Trending is split into Local (everything outside the World category)
  // and World. Each feed shows "trending"-tagged stories first, then tops up with
  // the latest stories from the same segment.
  const { trendingLocal, trendingWorld } = useMemo(() => {
    const isTrendingTagged = (item) =>
      [item?.tag_name, ...(Array.isArray(item?.tag) ? item.tag.map((tag) => tag?.tag_name) : [])]
        .filter(Boolean)
        .join(' ')
        .toLowerCase()
        .includes('trending')
    const buildFeed = (items) =>
      uniqueItems([...items.filter(isTrendingTagged), ...items]).slice(0, 8)

    // Both trending feeds stay visible in every edition (CR #10).
    return {
      trendingLocal: buildFeed(localNews),
      trendingWorld: buildFeed(worldNews)
    }
  }, [localNews, worldNews])

  const langCode = currentLanguage?.code || 'en'
  const technology = getCategoryItems('technology', 0)
  const business = getCategoryItems('business', 2)
  const cityItems = uniqueItems([
    ...getCategoryItems('politics', 7),
    ...getCategoryItems('top-news', 9),
    ...news
  ]).slice(0, 10)
  const exclusiveItems = uniqueItems([
    ...news.filter((_, index) => index % 3 === 0),
    ...business,
    ...technology
  ])
  const categorySections = (categories || [])
    .map((category) => ({ category, items: categoryNewsMap[category.id] || [] }))
    .filter((section) => section.items.length)

  return (
    <Layout>
      <main className="iq-homepage">
        <BreakingTicker items={breakingNews.length ? breakingNews : news} langCode={langCode} />

        {loading ? (
          <div className="min-h-[420px] flex items-center justify-center"><Loader /></div>
        ) : news.length ? (
          <div className="container iq-homepage-content">
            <LeadNewsSection items={news} breakingItems={breakingNews} videos={videos} langCode={langCode} />

            <ExclusiveSection items={exclusiveItems} langCode={langCode} />

            {webStories.length > 0 && (
              <div className="iq-editorial-section iq-web-stories-section">
                <WebStoriesRail stories={webStories} title="Web Stories" langCode={langCode} />
              </div>
            )}

            <CityNewsSection items={cityItems} langCode={langCode} />
            <MultiColumnNewsSection
              langCode={langCode}
              columns={[
                {
                  title: getCategory('technology', 0)?.category_name || 'Technology',
                  href: `/${langCode}/categories-news/technology`,
                  items: technology.slice(0, 5)
                },
                {
                  title: getCategory('business', 2)?.category_name || 'Business',
                  href: `/${langCode}/categories-news/business`,
                  items: business.slice(0, 5)
                },
                {
                  title: 'Also In News',
                  href: `/${langCode}/all-breaking-news`,
                  items: breakingNews.slice(0, 5),
                  type: 'breaking'
                }
              ]}
            />
            <LifestyleSection groups={lifestyleGroups} langCode={langCode} />
            <TrendingSection
              title="Trending News (Local)"
              href={`/${langCode}/tag/trending`}
              items={trendingLocal}
              langCode={langCode}
            />
            <TrendingSection
              title="Trending News (World)"
              href={`/${langCode}/categories-news/${WORLD_SLUG}`}
              items={trendingWorld}
              langCode={langCode}
            />
            <VideoNewsSection videos={videos} articles={getCategoryItems('entertainment', 5)} langCode={langCode} />

            <div className="iq-category-section-grid">
              {categorySections.map(({ category, items }) => (
                <CategoryEditorialSection
                  key={category.id}
                  category={category}
                  items={items.slice(0, 6)}
                  langCode={langCode}
                />
              ))}
            </div>

            <MoreStoriesSection items={news} langCode={langCode} />
          </div>
        ) : edition !== 'IN' && localNews.length ? (
          <div className="container py-16 iq-edition-empty">
            <p>
              No stories in the {EDITIONS.find((item) => item.code === edition)?.label || 'selected edition'} yet.
            </p>
            <button type="button" className="iq-plan-cta" onClick={() => setEdition('IN')}>
              Switch to India Edition
            </button>
          </div>
        ) : (
          <div className="container py-16"><NoDataFound text="No news is available right now." /></div>
        )}
      </main>

      {process.env.NEXT_PUBLIC_SEO === 'false' && adsenseUrl?.length > 0 && (
        <script async src={adsenseUrl} crossOrigin="anonymous" />
      )}
    </Layout>
  )
}

export default HomePage
