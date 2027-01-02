<dl class="if-figures">
    @foreach($stats as $label => $value)
        <div>
            <dt>{{ $label }}</dt>
            <dd>{{ $value }}</dd>
        </div>
    @endforeach
</dl>
