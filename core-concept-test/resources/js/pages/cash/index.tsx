import { Head, router, usePage } from '@inertiajs/react';
import CashSessionDemo from '@/components/cash-session-demo';
import { dashboard } from '@/routes';

export default function CashIndex() {
    const { currentTeam } = usePage().props;

    return (
        <>
            <Head title="Caja" />
            <CashSessionDemo
                onBack={() =>
                    currentTeam
                        ? router.visit(dashboard(currentTeam.slug))
                        : window.history.back()
                }
            />
        </>
    );
}
