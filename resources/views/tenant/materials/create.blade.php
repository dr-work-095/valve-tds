<x-layouts.dashboard :page-title="'Add material'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <h1 class="page-title mt-3 mb-4">Add material</h1>
        <form class="panel panel-body" method="POST" action="{{ route('tenant.materials.store') }}">
            @include('tenant.materials.form')
            <button type="submit" class="btn btn-primary btn-primary--solid mt-5">Create material</button>
        </form>
    </div>
</x-layouts.dashboard>
