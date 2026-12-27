import { useEffect } from 'react'
import { Navigate, Route, Routes, useLocation } from 'react-router-dom'
import Footer from './components/Footer'
import Header from './components/Header'
import RequireUser from './components/RequireUser'
import { loadUser } from './lib/api'
import AccountLayout from './pages/account/AccountLayout'
import OrdersPage from './pages/account/OrdersPage'
import ProfilePage from './pages/account/ProfilePage'
import ReferralsPage from './pages/account/ReferralsPage'
import SecurityPage from './pages/account/SecurityPage'
import AuthPage from './pages/AuthPage'
import CartPage from './pages/CartPage'
import GuidePage from './pages/GuidePage'
import HomePage from './pages/HomePage'
import NotFoundPage from './pages/NotFoundPage'
import OrderPage from './pages/OrderPage'
import ProductPage from './pages/ProductPage'
import StorePage from './pages/StorePage'

export default function App() {
  const { pathname } = useLocation()

  useEffect(loadUser, [])

  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  return (
    <>
      <Header />
      {/* Homepage blocks have full-width backgrounds, so they bring their own containers. */}
      <main className={pathname === '/' ? undefined : 'container'}>
        <Routes>
          <Route path="/" element={<HomePage />} />
          <Route path="/store" element={<StorePage />} />
          <Route path="/product/:slug" element={<ProductPage />} />
          <Route path="/how-it-works" element={<GuidePage />} />
          <Route path="/cart" element={<CartPage />} />
          <Route path="/login" element={<AuthPage key="login" mode="login" />} />
          <Route path="/register" element={<AuthPage key="register" mode="register" />} />
          <Route element={<RequireUser />}>
            <Route path="/account" element={<AccountLayout />}>
              <Route index element={<ProfilePage />} />
              <Route path="orders" element={<OrdersPage />} />
              <Route path="security" element={<SecurityPage />} />
              <Route path="referrals" element={<ReferralsPage />} />
            </Route>
            <Route path="/orders" element={<Navigate to="/account/orders" replace />} />
            <Route path="/orders/:number" element={<OrderPage />} />
          </Route>
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </main>
      <Footer />
    </>
  )
}
