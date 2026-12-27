<x-layouts.dashboard :page-title="'Add valve model'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <h1 class="page-title mt-3 mb-4">Add valve model</h1>
        <form class="panel panel-body" method="POST" action="{{ route('tenant.valve-models.store') }}" enctype="multipart/form-data">
            @include('tenant.valve-models.form')
            <button type="submit" class="btn btn-primary btn-primary--solid mt-5">Create valve model</button>
        </form>
    </div>
</x-layouts.dashboard>
