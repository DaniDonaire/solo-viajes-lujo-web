<?php
http_response_code(410);
header('Content-Type: text/plain; charset=UTF-8');
exit('Esta ruta antigua ya no está disponible. Abre el formulario actual del panel.');
