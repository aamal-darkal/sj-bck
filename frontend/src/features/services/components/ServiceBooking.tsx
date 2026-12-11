import { useState } from 'react'
import { useNavigate } from 'react-router'
import { Button, Card, Stack } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { BookingForm } from '../../bookings/components/BookingForm'

/** Booking straight from a service page, outside any plan. */
export function ServiceBooking({ service }: { service: { id: number; name: string } }) {
  const { user } = useAuth()
  const navigate = useNavigate()
  const [isOpen, setIsOpen] = useState(false)

  if (user?.role !== 'tourist' || !user.email_verified) {
    return null
  }

  return (
    <Card>
      {isOpen ? (
        <BookingForm
          draft={{ serviceId: service.id, serviceName: service.name, planItemId: null, startDate: '', endDate: '', persons: 1 }}
          onBooked={(booking) => navigate(`/bookings/${booking.id}`)}
          onCancel={() => setIsOpen(false)}
        />
      ) : (
        <Stack direction="row">
          <Button onClick={() => setIsOpen(true)}>احجز هذه الخدمة</Button>
        </Stack>
      )}
    </Card>
  )
}
