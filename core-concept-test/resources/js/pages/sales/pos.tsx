import { router, usePage } from '@inertiajs/react';
import PointOfSale from '@/components/point-of-sale';

export default function PosPage() {
    const { currentTeam } = usePage().props;
    return <PointOfSale
        onBack={() => currentTeam ? router.visit(`/${currentTeam.slug}/dashboard`) : window.history.back()}
        onOpenCash={() => currentTeam && router.visit(`/${currentTeam.slug}/cash`)}
    />;
}
