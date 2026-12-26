import { createBrowserRouter, Navigate, type RouteObject } from 'react-router'
import { AdminPlacesPage, EditPlacePage, NewPlacePage } from '../features/admin-places/pages/AdminPlacePages'
import { CatalogLayout } from '../features/admin-catalog/pages/CatalogLayout'
import { CategoriesPage, ComplaintReasonsPage, InterestsPage, TransportModesPage } from '../features/admin-catalog/pages/CatalogPages'
import { EmailVerifiedPage } from '../features/auth/pages/EmailVerifiedPage'
import { ForgotPasswordPage } from '../features/auth/pages/ForgotPasswordPage'
import { LoginPage } from '../features/auth/pages/LoginPage'
import { RegisterPage } from '../features/auth/pages/RegisterPage'
import { ResetPasswordPage } from '../features/auth/pages/ResetPasswordPage'
import { VerifyEmailPage } from '../features/auth/pages/VerifyEmailPage'
import { ProviderDashboardPage } from '../features/provider/pages/ProviderDashboardPage'
import { ProviderBookingPage, ProviderBookingsPage } from '../features/provider-bookings/pages/ProviderBookingPages'
import { EditGroupTripPage, NewGroupTripPage, OfficeGroupTripPage, OfficeGroupTripsPage } from '../features/provider-group-trips/pages/OfficeGroupTripPages'
import { IntegrationPage } from '../features/provider-integration/pages/IntegrationPage'
import { EditServicePage, NewServicePage } from '../features/provider-services/pages/ServiceEditorPages'
import { ProviderServicesPage } from '../features/provider-services/pages/ProviderServicesPage'
import { ProviderProfilePage } from '../features/provider-profile/pages/ProviderProfilePage'
import { ProviderRatingsPage } from '../features/provider-ratings/pages/ProviderRatingsPage'
import { ProviderRegisterPage } from '../features/provider/pages/ProviderRegisterPage'
import { ProviderStatusPage } from '../features/provider/pages/ProviderStatusPage'
import { TemplateEditorPage } from '../features/admin-templates/pages/TemplateEditorPage'
import { TemplatesPage } from '../features/admin-templates/pages/TemplatesPage'
import { AdminProvidersPage } from '../features/admin-providers/pages/AdminProvidersPage'
import { AdminUsersPage } from '../features/admin-users/pages/AdminUsersPage'
import { AdminRatingsPage } from '../features/admin-ratings/pages/AdminRatingsPage'
import { AdminBookingsPage } from '../features/admin-bookings/pages/AdminBookingsPage'
import { AdminDashboardPage } from '../features/admin-stats/pages/AdminDashboardPage'
import { BookingRecordsPage, GroupTripRecordsPage, PlanRecordsPage, ServiceRecordsPage } from '../features/admin-records/pages/RecordPages'
import { AdminComplaintPage, AdminComplaintsPage } from '../features/admin-complaints/pages/AdminComplaintPages'
import { BookingPage, MyBookingsPage } from '../features/bookings/pages/BookingPages'
import { ProfilePage } from '../features/profile/pages/ProfilePage'
import { GroupTripPage, GroupTripsPage, MyGroupTripsPage } from '../features/group-trips/pages/GroupTripPages'
import { NewPlanPage, PlanPage, PlansPage } from '../features/plans/pages/PlanPages'
import { MapPage } from '../features/map/pages/MapPage'
import { PlaceDetailPage } from '../features/places/pages/PlaceDetailPage'
import { PlacesPage } from '../features/places/pages/PlacesPage'
import { ProviderPage } from '../features/providers/pages/ProviderPage'
import { ServiceDetailPage } from '../features/services/pages/ServiceDetailPage'
import { MyComplaintsPage } from '../features/complaints/pages/MyComplaintsPage'
import { NotificationsPage } from '../features/notifications/pages/NotificationsPage'
import { AppLayout } from './layout/AppLayout'
import { HomePage } from '../features/home/pages/HomePage'
import { NotFoundPage } from './pages/placeholders'
import { RequireApprovedProvider, RequireAuth, RequireGuest } from './routing/guards'

export const routes: RouteObject[] = [
  {
    element: <AppLayout />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'email-verified', element: <EmailVerifiedPage /> },
      { path: 'map', element: <MapPage /> },
      { path: 'places', element: <PlacesPage /> },
      { path: 'places/:placeId', element: <PlaceDetailPage /> },
      { path: 'providers/:providerId', element: <ProviderPage /> },
      { path: 'services/:serviceId', element: <ServiceDetailPage /> },
      { path: 'group-trips', element: <GroupTripsPage /> },
      { path: 'group-trips/:tripId', element: <GroupTripPage /> },
      {
        element: <RequireGuest />,
        children: [
          { path: 'login', element: <LoginPage /> },
          { path: 'register', element: <RegisterPage /> },
          { path: 'forgot-password', element: <ForgotPasswordPage /> },
          { path: 'reset-password', element: <ResetPasswordPage /> },
          { path: 'provider/register', element: <ProviderRegisterPage /> },
        ],
      },
      {
        element: <RequireAuth roles={['provider']} />,
        children: [
          { path: 'provider/status', element: <ProviderStatusPage /> },
          { path: 'provider/profile', element: <ProviderProfilePage /> },
          {
            element: <RequireApprovedProvider />,
            children: [
              { path: 'provider', element: <ProviderDashboardPage /> },
              { path: 'provider/services', element: <ProviderServicesPage /> },
              { path: 'provider/services/new', element: <NewServicePage /> },
              { path: 'provider/services/:serviceId', element: <EditServicePage /> },
              { path: 'provider/group-trips', element: <OfficeGroupTripsPage /> },
              { path: 'provider/group-trips/new', element: <NewGroupTripPage /> },
              { path: 'provider/group-trips/:tripId', element: <OfficeGroupTripPage /> },
              { path: 'provider/group-trips/:tripId/edit', element: <EditGroupTripPage /> },
              { path: 'provider/bookings', element: <ProviderBookingsPage /> },
              { path: 'provider/ratings', element: <ProviderRatingsPage /> },
              { path: 'provider/integration', element: <IntegrationPage /> },
              { path: 'provider/bookings/:bookingId', element: <ProviderBookingPage /> },
            ],
          },
        ],
      },
      {
        element: <RequireAuth allowUnverified />,
        children: [{ path: 'verify-email', element: <VerifyEmailPage /> }],
      },
      {
        element: <RequireAuth />,
        children: [{ path: 'notifications', element: <NotificationsPage /> }],
      },
      {
        element: <RequireAuth roles={['tourist']} />,
        children: [
          { path: 'plans', element: <PlansPage /> },
          { path: 'plans/new', element: <NewPlanPage /> },
          { path: 'plans/:planId', element: <PlanPage /> },
          { path: 'bookings', element: <MyBookingsPage /> },
          { path: 'bookings/:bookingId', element: <BookingPage /> },
          { path: 'my-group-trips', element: <MyGroupTripsPage /> },
          { path: 'complaints', element: <MyComplaintsPage /> },
          { path: 'profile', element: <ProfilePage /> },
        ],
      },
      {
        path: 'admin',
        element: <RequireAuth roles={['admin']} />,
        children: [
          { index: true, element: <AdminDashboardPage /> },
          { path: 'users', element: <AdminUsersPage /> },
          { path: 'providers', element: <AdminProvidersPage /> },
          { path: 'ratings', element: <AdminRatingsPage /> },
          { path: 'bookings', element: <AdminBookingsPage /> },
          { path: 'all-bookings', element: <BookingRecordsPage /> },
          { path: 'plans', element: <PlanRecordsPage /> },
          { path: 'services', element: <ServiceRecordsPage /> },
          { path: 'group-trips', element: <GroupTripRecordsPage /> },
          { path: 'complaints', element: <AdminComplaintsPage /> },
          { path: 'complaints/:complaintId', element: <AdminComplaintPage /> },
          {
            path: 'catalog',
            element: <CatalogLayout />,
            children: [
              { index: true, element: <Navigate to="categories" replace /> },
              { path: 'categories', element: <CategoriesPage /> },
              { path: 'interests', element: <InterestsPage /> },
              { path: 'transport-modes', element: <TransportModesPage /> },
              { path: 'complaint-reasons', element: <ComplaintReasonsPage /> },
            ],
          },
          { path: 'templates', element: <TemplatesPage /> },
          { path: 'templates/:templateId', element: <TemplateEditorPage /> },
          { path: 'places', element: <AdminPlacesPage /> },
          { path: 'places/new', element: <NewPlacePage /> },
          { path: 'places/:placeId', element: <EditPlacePage /> },
        ],
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]

export function createAppRouter() {
  return createBrowserRouter(routes)
}
