import Meta from '@/components/commonComponents/seo/Meta'
import dynamic from 'next/dynamic'

const SubscriptionPlans = dynamic(() => import('../../../components/pagesComponent/SubscriptionPlans.jsx'), { ssr: false })

const Index = () => (
  <>
    <Meta
      title="Subscription Plans"
      description="Subscribe to IQ News for trusted national, state and world news."
    />
    <SubscriptionPlans />
  </>
)

export default Index
