<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>OT Procedure Register</title>
    @include('ot.procedure_register._styles')
</head>
<body class="ot-print-page" onload="window.print()">
@include('ot.procedure_register._sheet', ['records' => $records, 'month' => $month, 'print' => true, 'hospital' => $hospital])
</body>
</html>
