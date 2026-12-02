USE munoz_costazos_db;

INSERT INTO CLIENTE (nombre, apellido, dni, email, password, rol, localidad, telefono, es_socio) VALUES
('Administrador', 'General', '00000000', 'admin@derechupete.com', '$2y$10$e7QvQ/t5F2e90eYJ9z0M2.w2QzG/Z4w2.Z3Q1e2Z3Q4e5Z6Q7e8Z9', 'admin', 'Bahía Blanca', '2914753494', TRUE),
('Josuke', 'Higashikata', '35123456', 'josuke@morioh.com', '$2y$10$e7QvQ/t5F2e90eYJ9z0M2.w2QzG/Z4w2.Z3Q1e2Z3Q4e5Z6Q7e8Z9', 'cliente', 'Bahía Blanca', '2914567890', TRUE),
('Yasuho', 'Hirose', '28987654', 'yasuho@morioh.com', '$2y$10$e7QvQ/t5F2e90eYJ9z0M2.w2QzG/Z4w2.Z3Q1e2Z3Q4e5Z6Q7e8Z9', 'cliente', 'Olavarría', '2284123456', FALSE);

INSERT INTO PROMOCION (descripcion, porcentaje_descuento) VALUES 
('Descuento de Cliente Frecuente', 20.00);

INSERT INTO CLIENTE_PROMOCION (id_cliente, id_promocion) VALUES 
(2, 1);

INSERT INTO PRODUCTO (nombre, descripcion, categoria, estacion, precio_unitario, imagen_url, stock, disponible_hoy) VALUES
('Milanesa con Puré', 'Tierna milanesa de carne vacuna acompañada de cremoso puré de papas casero.', 'Plato Principal', 'Anual', 5000.00, 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=800&q=80', 20, TRUE),
('Pollo con Ensalada', 'Pechuga de pollo a la plancha condimentada con finas hierbas y ensalada fresca.', 'Plato Principal', 'Anual', 4800.00, 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?auto=format&fit=crop&w=800&q=80', 17, TRUE),
('Ensalada de Frutas', 'Mezcla natural de frutas de estación troceadas.', 'Postre', 'Anual', 1500.00, 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=800&q=80', 15, TRUE),
('Gelatina', 'Refrescante gelatina sabor frutilla.', 'Postre', 'Anual', 1000.00, 'https://images.unsplash.com/photo-1551024709-8f23befc6f87?auto=format&fit=crop&w=800&q=80', 12, TRUE),
('Gaseosa 500ml', 'Bebida refrescante individual.', 'Bebida', 'Anual', 1200.00, 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=800&q=80', 30, TRUE);