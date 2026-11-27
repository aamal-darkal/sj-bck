import { useMutation } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { authApi } from '../api/authApi'
import { useAuth } from './AuthContext'

/** Revokes the token on the server, then ends the local session even if the request fails. */
export function useLogout() {
  const { endSession } = useAuth()
  const navigate = useNavigate()

  return useMutation({
    mutationFn: authApi.logout,
    onSettled: () => {
      endSession()
      navigate('/login', { replace: true })
    },
  })
}
