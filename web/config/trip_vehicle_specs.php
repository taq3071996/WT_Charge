<?php

// Thông số tham khảo cho các mẫu xe trong trip_vehicles.php:
// [dung lượng pin dùng được (kWh), mức tiêu hao (kWh/100 km)].
// Mỗi mẫu lấy một phiên bản đại diện. Xe thật có thể khác, nên người dùng
// đã đăng nhập có thể nhập số của mình ở trang "Xe của tôi".
//
// Nguồn: ev-database.org (dung lượng dùng được, tiêu hao thực tế ước tính), xem ngày 27/12/2026.
// Dòng ghi "ước lượng": pin theo công bố của hãng, tiêu hao do nhóm tự ước lượng
// vì chưa tìm được số đo độc lập.
return [
    'vf3' => [18.64, 11.0],            // ước lượng (công bố đăng kiểm 8,3)
    'vf5' => [37.23, 14.0],            // ước lượng (công bố đăng kiểm 11,5)
    'vf6' => [59.6, 19.2],             // VF 6 Plus
    'vf7' => [75.3, 19.0],             // VF 7 Plus, ước lượng (WLTP 17,5)
    'vf8' => [87.7, 21.9],             // VF 8 Plus
    'vf9' => [123.0, 25.0],            // ước lượng (các nguồn ghi 22,2-26,3)

    'tesla_model3' => [60.0, 13.3],    // RWD
    'tesla_modely' => [60.0, 15.8],    // RWD

    'byd_dolphin' => [60.48, 17.3],    // 60.4 kWh
    'byd_atto3' => [60.5, 17.8],       // 2025
    'byd_seal' => [82.5, 17.2],        // RWD Design

    'hyundai_ioniq5' => [80.0, 17.8],  // 84 kWh RWD
    'hyundai_ioniq6' => [80.0, 14.7],  // 84 kWh RWD

    'kia_ev6' => [80.0, 17.6],         // Long Range 2WD
    'kia_ev9' => [96.0, 21.3],         // 99.8 kWh RWD

    'bmw_i4' => [81.3, 15.5],          // eDrive40
    'bmw_ix' => [71.0, 19.7],          // xDrive40

    'mercedes_eqa' => [70.5, 16.8],    // EQA 250+
    'mercedes_eqb' => [70.5, 17.0],    // EQB 250+
    'mercedes_eqe' => [96.0, 17.3],    // EQE 350+
    'mercedes_eqs' => [122.0, 15.9],   // EQS 450+

    'geely_ex5' => [60.22, 18.2],      // bán ở châu Âu với tên E5 Pro
    'geely_ex2' => [35.35, 16.4],      // bán ở châu Âu với tên E2 35 kWh
];
