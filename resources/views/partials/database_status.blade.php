<div class="form-group mb-0">
    @php
        $statuses = method_exists($formModel, 'getDatabaseTableStatuses') 
            ? $formModel->getDatabaseTableStatuses() 
            : [];
    @endphp

    @if(empty($statuses))
        <div class="alert alert-info">
            No database migrations found for this extension.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr>
                        <th>Table Name</th>
                        <th>Row Count</th>
                        <th>Migration File</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($statuses as $status)
                        <tr>
                            <td><code>{{ $status['table'] }}</code></td>
                            <td>
                                @if($status['exists'])
                                    {{ $status['count'] }} rows
                                @else
                                    <span class="text-danger">Missing</span>
                                @endif
                            </td>
                            <td>
                                <small class="text-muted">{{ $status['migration'] }}</small>
                            </td>
                            <td>
                                @if($status['exists'])
                                    <span class="badge bg-success">OK</span>
                                @elseif($status['completed'])
                                    <span class="badge bg-danger" title="Migration is marked as run, but table is missing">Error (Completed but missing)</span>
                                @else
                                    <span class="badge bg-warning text-dark">Pending Migration</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
