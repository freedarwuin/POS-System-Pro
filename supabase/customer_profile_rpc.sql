-- Perfil de cliente consultado por el POS mediante RPC.
-- Ejecutar en Supabase SQL Editor después de crear public.pos_customers.
-- La función solo devuelve el perfil asociado al UUID recibido.

create or replace function public.pos_customer_profile(p_installation_id uuid)
returns table(full_name text, company text)
language sql
stable
security definer
set search_path = pg_catalog, public
as $$
    select c.full_name, c.company
    from public.pos_customers as c
    where c.installation_id = p_installation_id
    limit 1;
$$;

revoke all on function public.pos_customer_profile(uuid) from public;
revoke all on function public.pos_customer_profile(uuid) from authenticated;
grant execute on function public.pos_customer_profile(uuid) to anon;

-- Asegura que la función pueda ser llamada a través de la API REST de Supabase.
grant usage on schema public to anon;
