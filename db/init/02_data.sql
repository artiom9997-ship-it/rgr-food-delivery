
USE food_delivery;

SET NAMES utf8mb4;

INSERT INTO users (name, phone, email) VALUES
('Іван Петренко', '+380671111111', 'ivan@gmail.com'),
('Олег Коваль', '+380672222222', 'oleg@gmail.com'),
('Анна Шевченко', '+380673333333', 'anna@gmail.com');

INSERT INTO couriers (name, phone, status) VALUES
('Максим Бондар', '+380681111111', 'available'),
('Андрій Мельник', '+380682222222', 'busy'),
('Дмитро Ткач', '+380683333333', 'available');

INSERT INTO orders
(user_id, courier_id, restaurant, dish_name, delivery_address, total_price)
VALUES
(
    1, 1, 'Pizza House',
    'Піца Маргарита',
    'м. Київ, вул. Шевченка, 10',
    250.00
),
(
    2, 2, 'Burger Club',
    'Чізбургер',
    'м. Київ, вул. Хрещатика, 20',
    180.00
),
(
    3, 3, 'Sushi Bar',
    'Філадельфія',
    'м. Київ, вул. Лесі Українки, 15',
    320.00
);
