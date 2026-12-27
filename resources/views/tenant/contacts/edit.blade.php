<x-layouts.dashboard :page-title="'Edit contact'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <h1 class="page-title mt-3 mb-4">Edit contact</h1>
        <form class="panel panel-body" method="POST" action="{{ route('tenant.contacts.update', $customer) }}">
            @csrf @method('PUT')
            @include('tenant.contacts.form', ['customer' => $customer])
            <button type="submit" class="btn btn-primary btn-lg btn-primary--solid mt-5">Save contact</button>
        </form>
    </div>
</x-layouts.dashboard>
