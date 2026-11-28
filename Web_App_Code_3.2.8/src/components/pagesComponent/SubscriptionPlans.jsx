'use client'
import { useEffect, useState } from 'react'
import { useSelector } from 'react-redux'
import toast from 'react-hot-toast'
import { FiCheck, FiStar } from 'react-icons/fi'
import Layout from '../layout/Layout'
import Breadcrumb from '../breadcrumb/Breadcrumb'
import Loader from '../commonComponents/Loader'
import { subscriptionApi } from '@/utils/api/api'
import { userDataSelector } from '../store/reducers/userReducer'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog'

// Client CR #02: "Subscribe to Us" opens this page listing the active plans
// managed in Admin > Subscriptions > Subscription Plans.

const formatPrice = (price, currency) => {
  try {
    return new Intl.NumberFormat(currency === 'INR' ? 'en-IN' : 'en-US', {
      style: 'currency',
      currency: currency || 'INR',
      maximumFractionDigits: Number(price) % 1 === 0 ? 0 : 2,
    }).format(Number(price) || 0)
  } catch {
    return `${currency || ''} ${price}`
  }
}

const periodLabel = (plan) => {
  if (plan.duration_type === 'lifetime') return 'one-time'
  if (Number(plan.duration) === 1) return `per ${plan.duration_type}`
  return `for ${plan.duration_label}`
}

const apiMessage = (error, fallback) =>
  error?.response?.data?.message || error?.message || fallback

const SubscriptionPlans = () => {
  const userData = useSelector(userDataSelector)
  const [plans, setPlans] = useState([])
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState('')
  const [selectedPlan, setSelectedPlan] = useState(null)
  const [submitting, setSubmitting] = useState(false)
  const [form, setForm] = useState({ name: '', email: '', phone: '', message: '' })

  useEffect(() => {
    let active = true
    subscriptionApi
      .getPlans()
      .then(({ data }) => {
        if (!active) return
        if (data?.error) throw new Error(data?.message)
        setPlans(Array.isArray(data?.data?.data) ? data.data.data : [])
      })
      .catch((error) => active && setLoadError(apiMessage(error, 'Could not load plans. Please try again later.')))
      .finally(() => active && setLoading(false))
    return () => { active = false }
  }, [])

  const openPlan = (plan) => {
    setForm((prev) => ({
      ...prev,
      name: prev.name || userData?.data?.name || '',
      email: prev.email || userData?.data?.email || '',
      phone: prev.phone || userData?.data?.mobile || '',
    }))
    setSelectedPlan(plan)
  }

  const onChange = (event) => setForm((prev) => ({ ...prev, [event.target.name]: event.target.value }))

  const onSubmit = async (event) => {
    event.preventDefault()
    if (!selectedPlan || submitting) return
    setSubmitting(true)
    try {
      const { data } = await subscriptionApi.requestPlan({ plan_id: selectedPlan.id, ...form })
      if (data?.error) throw new Error(data?.message)
      toast.success(data?.message || 'Your subscription request has been received.')
      setSelectedPlan(null)
      setForm((prev) => ({ ...prev, message: '' }))
    } catch (error) {
      toast.error(apiMessage(error, 'Something went wrong. Please try again.'))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <Layout>
      <Breadcrumb secondElement="Subscription Plans" />
      <section className="container py-8 commonMT iq-plans">
        <div className="iq-plans-header">
          <span className="iq-plans-kicker">Subscribe to IQ News</span>
          <h1 style={{ fontFamily: 'var(--headline-font-family)' }}>Choose your plan</h1>
          <p>Trusted national, state and world news. Pick a plan and our team will get you set up.</p>
        </div>

        {loading ? (
          <div className="min-h-[300px] flex items-center justify-center"><Loader /></div>
        ) : loadError ? (
          <p className="iq-plans-empty">{loadError}</p>
        ) : plans.length === 0 ? (
          <p className="iq-plans-empty">Subscription plans are coming soon. Please check back shortly.</p>
        ) : (
          <div className="iq-plans-grid">
            {plans.map((plan) => (
              <article key={plan.id} className={plan.is_popular ? 'iq-plan-card popular' : 'iq-plan-card'}>
                {plan.is_popular && (
                  <span className="iq-plan-badge"><FiStar aria-hidden="true" /> Most Popular</span>
                )}
                <h2>{plan.name}</h2>
                {plan.description && <p className="iq-plan-desc">{plan.description}</p>}
                <div className="iq-plan-price">
                  <strong>{formatPrice(plan.price, plan.currency)}</strong>
                  <span>{periodLabel(plan)}</span>
                </div>
                {plan.features?.length > 0 && (
                  <ul className="iq-plan-features">
                    {plan.features.map((feature, index) => (
                      <li key={`${plan.id}-${index}`}><FiCheck aria-hidden="true" /> {feature}</li>
                    ))}
                  </ul>
                )}
                <button type="button" className="iq-plan-cta" onClick={() => openPlan(plan)}>
                  Choose {plan.name}
                </button>
              </article>
            ))}
          </div>
        )}
      </section>

      <Dialog open={Boolean(selectedPlan)} onOpenChange={(open) => !open && setSelectedPlan(null)}>
        <DialogContent className="iq-plan-dialog sm:max-w-[460px]">
          <DialogTitle>Subscribe: {selectedPlan?.name}</DialogTitle>
          <DialogDescription>
            {selectedPlan && `${formatPrice(selectedPlan.price, selectedPlan.currency)} ${periodLabel(selectedPlan)}. `}
            Share your details and our team will contact you to activate your subscription.
          </DialogDescription>
          <form className="iq-plan-form" onSubmit={onSubmit}>
            <label>
              Full name *
              <input name="name" value={form.name} onChange={onChange} required maxLength={120} autoComplete="name" />
            </label>
            <label>
              Email *
              <input name="email" type="email" value={form.email} onChange={onChange} required maxLength={191} autoComplete="email" />
            </label>
            <label>
              Phone
              <input name="phone" type="tel" value={form.phone} onChange={onChange} maxLength={20} pattern="[0-9+\-\s()]{6,20}" autoComplete="tel" />
            </label>
            <label>
              Message
              <textarea name="message" value={form.message} onChange={onChange} rows={3} maxLength={500} />
            </label>
            <button type="submit" className="iq-plan-cta" disabled={submitting}>
              {submitting ? 'Submitting…' : 'Request subscription'}
            </button>
          </form>
        </DialogContent>
      </Dialog>
    </Layout>
  )
}

export default SubscriptionPlans
