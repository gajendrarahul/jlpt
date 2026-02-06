<x-mail::message>
# New Todo Created!

You have successfully created a new Todo item. Here are the details:

<x-mail::panel>
## {{ $todo->title }}

{{ $todo->description ?: 'No description provided.' }}

**Status:** {{ $todo->completed ? 'Completed' : 'Pending' }}
</x-mail::panel>

<x-mail::button :url="config('app.url')">
View Dashboard
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
