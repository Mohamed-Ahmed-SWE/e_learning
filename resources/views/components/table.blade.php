<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="table table-striped mt-3  text-center">
        <thead>
            <tr>
                {{ $tableHead }}
            </tr>
        </thead>
        <tbody>
            <tr>
                {{ $tableBody }}

            </tr>
        </tbody>
    </table>
</div>
