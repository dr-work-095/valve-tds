<x-layouts.dashboard :page-title="'Add contact'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <h1 class="page-title mt-3 mb-4">Add contact</h1>
        <form class="panel panel-body" method="POST" action="{{ route('tenant.contacts.store') }}">
            @include('tenant.contacts.form')
            <button type="submit" class="btn btn-primary btn-lg btn-primary--solid mt-5">Create contact</button>
        </form>
    </div>
</x-layouts.dashboard>
