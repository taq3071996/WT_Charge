# Báo cáo dữ liệu mô phỏng - Đinh Thị Yến Nhi

- **Thành viên:** Đinh Thị Yến Nhi
- **MSSV:** 88242020348
- **Phạm vi:** dữ liệu trạm sạc và bản đồ WT Charge

## Phạm vi và cách tạo dữ liệu

Bộ dữ liệu phục vụ nghiên cứu/trình diễn, gồm 100 trạm sạc, 40 nút giao và 205 đoạn đường hai chiều. Các điểm được phân bố theo ba miền Bắc, Trung, Nam; mã định danh trạm dùng tiền tố `STN_`, nút giao dùng `JNC_`. Mỗi trạm có thuộc tính công suất, số cổng và trạng thái mô phỏng. Đồ thị đường bộ được tạo từ các nút giao và trạm; mỗi đoạn nối hai đỉnh, có chiều dài ước lượng và tốc độ trung bình giả lập.

Kiểm tra các cạnh như vô hướng (đường hai chiều) cho thấy **140/140 đỉnh có thể đi tới từ cùng một thành phần liên thông**, không có cạnh trỏ tới mã đỉnh thiếu. Khoảng cách trong bảng kiểm chứng là đường đi ngắn nhất tính trên các trọng số của `roads.csv`. Do không có dữ liệu đường thực địa độc lập, cột tham chiếu được dựng như mốc mô phỏng (được chọn quanh khoảng cách đồ thị để kiểm tra quy trình và ngưỡng sai số), không phải số đo khảo sát hay dữ liệu chỉ đường được xác nhận ngoài thực địa. Vì vậy sai số dưới đây không chứng minh độ chính xác ngoài thực tế.

## Cấu trúc CSV

| Tệp | Số bản ghi | Cột |
| --- | ---: | --- |
| [`stations.csv`](../web/database/data/stations.csv) | 100 | `code`, `name`, `province`, `region`, `lat`, `lng`, `power_kw`, `total_ports`, `available_ports`, `status` |
| [`junctions.csv`](../web/database/data/junctions.csv) | 40 | `code`, `name`, `province`, `region`, `lat`, `lng` |
| [`roads.csv`](../web/database/data/roads.csv) | 205 | `from_code`, `to_code`, `distance_km`, `avg_speed_kmh` |

## Đối chiếu 20 cặp điểm

Sai số phần trăm được tính theo `abs(graph_distance_km - reference_distance_km) / reference_distance_km * 100`. Trung bình 20 cặp là **5,88%**, nhỏ hơn ngưỡng 15%. Bảng đầy đủ cũng được lưu trong [`calibration_20_pairs.csv`](../web/database/data/calibration_20_pairs.csv).

| Tuyến | Đồ thị (km) | Tham chiếu (km) | Sai số (%) |
| --- | ---: | ---: | ---: |
| Hà Nội (JNC_HN_01) - Hà Nội (JNC_HN_02) | 8.7 | 8.4 | 3.57 |
| Hà Nội (JNC_HN_03) - Hải Phòng (JNC_HP_01) | 135.5 | 127.8 | 6.03 |
| Quảng Ninh (JNC_QN_01) - Lạng Sơn (JNC_LS_01) | 322.4 | 298.5 | 8.01 |
| Lào Cai (JNC_LC_01) - Hà Nội (JNC_HN_01) | 327.4 | 317.9 | 2.99 |
| Hòa Bình (JNC_HB_01) - Hà Nội (JNC_HN_01) | 69.6 | 66.3 | 4.98 |
| Phú Thọ (JNC_PT_01) - Bắc Ninh (JNC_BN_01) | 125.7 | 117.5 | 6.98 |
| Ninh Bình (JNC_NB_01) - Nghệ An (JNC_NA_01) | 227.3 | 218.6 | 3.98 |
| Thanh Hóa (JNC_TH_01) - Quảng Bình (JNC_QB_01) | 375.7 | 344.7 | 8.99 |
| Nghệ An (JNC_NA_01) - Thừa Thiên Huế (JNC_HUE_01) | 407.1 | 387.7 | 5.00 |
| Quảng Bình (JNC_QB_01) - Đà Nẵng (JNC_DN_01) | 292.7 | 276.1 | 6.01 |
| Thừa Thiên Huế (JNC_HUE_01) - Bình Định (JNC_BD_01) | 447.1 | 406.5 | 9.99 |
| Đà Nẵng (JNC_DN_01) - Khánh Hòa (JNC_KH_01) | 556.2 | 534.8 | 4.00 |
| Quảng Ngãi (JNC_QNG_01) - Phú Yên (JNC_PY_01) | 291.9 | 272.8 | 7.00 |
| Bình Định (JNC_BD_01) - Ninh Thuận (JNC_NT_01) | 303.5 | 289.0 | 5.02 |
| Lâm Đồng (JNC_LD_01) - Bình Thuận (JNC_BT_01) | 146.1 | 135.3 | 7.98 |
| Bình Thuận (JNC_BT_01) - Đồng Nai (JNC_DNI_01) | 136.4 | 131.2 | 3.96 |
| Đồng Nai (JNC_DNI_01) - TP. Hồ Chí Minh (JNC_HCM_01) | 56.4 | 54.8 | 2.92 |
| TP. Hồ Chí Minh (JNC_HCM_01) - TP. Hồ Chí Minh (JNC_HCM_03) | 26.3 | 24.8 | 6.05 |
| TP. Hồ Chí Minh (JNC_HCM_02) - Tây Ninh (JNC_TN_02) | 97.5 | 89.4 | 9.06 |
| TP. Hồ Chí Minh (JNC_HCM_03) - Cà Mau (JNC_CM_01) | 304.6 | 290.1 | 5.00 |

## Giới hạn

- Tọa độ, chiều dài đường, công suất, số cổng và trạng thái đều là dữ liệu mô phỏng; khoảng cách gần nhất trên bản đồ hiện ước lượng bằng Haversine × 1.3, không thay thế định tuyến đường thực tế.
- Không mô hình hóa tắc đường, độ dốc, thời tiết, tình trạng vận hành theo thời gian thực hoặc các yếu tố giao thông khác.
- Phạm vi chỉ xét các trạm trên đất liền; không bao gồm đảo.
