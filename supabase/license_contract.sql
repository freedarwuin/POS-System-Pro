-- Contrato de licencia aceptado una sola vez por instalación y versión.
create table if not exists public.pos_license_contract_acceptances (
    installation_id uuid not null references public.pos_installations(installation_id),
    contract_version text not null,
    fullname text not null,
    company text not null,
    license_type text not null,
    accepted_at timestamptz not null default now(),
    primary key (installation_id, contract_version)
);

alter table public.pos_license_contract_acceptances enable row level security;
revoke all on public.pos_license_contract_acceptances from public, anon, authenticated;

create or replace function public.pos_accept_license_contract(
    p_installation_id uuid,
    p_contract_version text,
    p_fullname text,
    p_company text,
    p_license_type text
)
returns jsonb
language plpgsql
security definer
set search_path = pg_catalog, public
as $$
declare
    v_license public.pos_installations%rowtype;
begin
    if p_installation_id is null or p_contract_version is null
       or length(trim(p_contract_version)) = 0 then
        return jsonb_build_object('status', 'invalid_request');
    end if;

    select * into v_license
    from public.pos_installations
    where installation_id = p_installation_id
      and status = 'active'
      and expires_at > now()
      and license_type in ('annual', 'vip');

    if not found then
        return jsonb_build_object('status', 'license_inactive');
    end if;

    insert into public.pos_license_contract_acceptances (
        installation_id, contract_version, fullname, company, license_type
    ) values (
        p_installation_id,
        trim(p_contract_version),
        coalesce(nullif(trim(p_fullname), ''), 'Cliente'),
        coalesce(nullif(trim(p_company), ''), 'Empresa'),
        p_license_type
    )
    on conflict (installation_id, contract_version) do update
    set fullname = excluded.fullname,
        company = excluded.company,
        license_type = excluded.license_type;

    return jsonb_build_object(
        'status', 'accepted',
        'contract_version', trim(p_contract_version),
        'accepted_at', now()
    );
end;
$$;

create or replace function public.pos_contract_acceptance_status(
    p_installation_id uuid,
    p_contract_version text
)
returns jsonb
language plpgsql
security definer
set search_path = pg_catalog, public
as $$
declare
    v_exists boolean;
    v_license public.pos_installations%rowtype;
begin
    select exists (
        select 1
        from public.pos_license_contract_acceptances
        where installation_id = p_installation_id
          and contract_version = p_contract_version
    ) into v_exists;

    select * into v_license
    from public.pos_installations
    where installation_id = p_installation_id;

    return jsonb_build_object(
        'accepted', coalesce(v_exists, false),
        'license_type', coalesce(v_license.license_type, 'demo'),
        'status', coalesce(v_license.status, 'expired'),
        'expires_at', v_license.expires_at
    );
end;
$$;

revoke all on function public.pos_accept_license_contract(uuid, text, text, text, text) from public, anon, authenticated;
revoke all on function public.pos_contract_acceptance_status(uuid, text) from public, anon, authenticated;
gr‌ant execute on function public.pos_accept_license_contract(uuid, text, text, text, text) to anon;
gr‌ant execute on function public.pos_contract_acceptance_status(uuid, text) to anon;
