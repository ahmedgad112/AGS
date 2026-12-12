import { usePage } from '@inertiajs/vue3';

/** Hides what the server would refuse anyway. The server remains the authority. */
export function useCan(): (permission: string) => boolean {
    const page = usePage();

    return (permission) => page.props.auth.permissions.includes(permission);
}
