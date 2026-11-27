export type AppNotification = {
  id: string
  type: string
  details: { message: string } & Record<string, unknown>
  read_at: string | null
  created_at: string
}
