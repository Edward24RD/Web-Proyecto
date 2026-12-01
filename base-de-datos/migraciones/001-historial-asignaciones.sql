-- Aplicar una sola vez en cada base creada antes de la vista de detalle.
ALTER TABLE historial
    MODIFY estado_nuevo ENUM('Pendiente', 'En proceso', 'En espera', 'Finalizada') NULL,
    ADD empleado_anterior_id INT,
    ADD empleado_nuevo_id INT,
    ADD FOREIGN KEY (empleado_anterior_id) REFERENCES empleados(id),
    ADD FOREIGN KEY (empleado_nuevo_id) REFERENCES empleados(id);
