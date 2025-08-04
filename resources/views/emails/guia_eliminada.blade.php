<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

</head>
<body>

<div style="margin: 0 !important; padding: 0 !important; width: 100%; max-width: 816px;">
    <!-- Imagen superior -->
    <img src="https://api.bennuu.mx/images/LogoBennuu.png" alt="Imagen Superior"
    	style="display: block;
            margin: 0 auto;
            width: 150px;
            height: auto;" 
    >

    <div style="background-color: #FFFFFF;
        padding: 20px;
        border: 20px solid #693575;">

      <div style="text-align: center;">
          Guía Eliminada
      </div>

      <br>
      <br>
      <div>
          <strong>Orden</strong> #{{ $guia_id }}
      </div>
      <div>
          <strong>Tipo</strong> {{ $tipo }}
      </div>
      <div>
          <strong>Usuario</strong> {{ $usuario }}
      </div>

      <br><br><br>
      <div style="text-align: center;">
        <strong>Bennuu</strong>
      </div>
    </div>

</div>

</body>
</html>