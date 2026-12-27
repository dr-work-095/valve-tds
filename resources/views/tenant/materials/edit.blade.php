<x-layouts.dashboard :page-title="'Edit material'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <h1 class="page-title mt-3 mb-4">Edit material</h1>
        <form class="panel panel-body" method="POST" action="{{ route('tenant.materials.update', $material) }}">
            @csrf @method('PUT')
            @include('tenant.materials.form', ['material' => $material])
            <button type="submit" class="btn btn-primary btn-primary--solid mt-5">Save material</button>
        </form>
    </div>
</x-layouts.dashboard>
