-- Chạy một lần trong Supabase SQL Editor để bổ sung email nhận thông báo.
ALTER TABLE public.orders ADD COLUMN IF NOT EXISTS customer_email varchar(255);
