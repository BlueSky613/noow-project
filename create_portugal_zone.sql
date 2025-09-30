-- Script para criar zona de Portugal usando formato POLYGON correto
-- Coordenadas que cobrem todo o território português

INSERT INTO zones (name, coordinates, status, created_at, updated_at, cash_on_delivery, digital_payment, offline_payment) 
VALUES (
    'Portugal',
    ST_GeomFromText('POLYGON((-9.266 42.154, -6.189 42.154, -6.189 36.838, -9.266 36.838, -9.266 42.154))'),
    1,
    NOW(),
    NOW(),
    1,
    1,
    1
);

-- Verificar se a zona foi criada
SELECT id, name, ST_AsText(coordinates) as coordinates_text FROM zones WHERE name = 'Portugal';

-- Testar se Lisboa (38.7223, -9.1393) está dentro da zona
SELECT 
    name,
    ST_Contains(coordinates, ST_GeomFromText('POINT(-9.1393 38.7223)')) as contains_lisboa
FROM zones 
WHERE name = 'Portugal';