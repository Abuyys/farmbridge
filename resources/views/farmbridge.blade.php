@if($currentRole === 'buyer')
    @include('buyer.dashboard')
@elseif($currentRole === 'farmer')
    @include('farmer.dashboard')
@elseif($currentRole === 'admin')
    @include('admin.dashboard')
@else
    @include('guest.landing')
@endif
