-- 心愿清单 MySQL 建表语句
-- 初始化程序会自动执行本文件；也可以在 phpMyAdmin 中手动导入。
-- 目标环境：MySQL 5.7+ / MySQL 8.0 / MariaDB 10.3+

CREATE TABLE IF NOT EXISTS `wish_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
    `name` VARCHAR(255) NOT NULL COMMENT '心愿名称',
    `image_path` VARCHAR(255) DEFAULT NULL COMMENT '图片相对路径',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '价格，单位元',
    `record_date` DATE NOT NULL COMMENT '记录日期',
    `remark` TEXT NULL COMMENT '备注',
    `status` TINYINT NOT NULL DEFAULT 0 COMMENT '0=心愿清单，1=已购买',
    `purchase_date` DATE DEFAULT NULL COMMENT '购买日期',
    `purchase_source` VARCHAR(255) DEFAULT NULL COMMENT '购买来源',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_status_record_date` (`status`, `record_date`),
    KEY `idx_status_purchase_date` (`status`, `purchase_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='心愿清单';
