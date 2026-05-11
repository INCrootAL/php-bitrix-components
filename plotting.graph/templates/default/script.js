window.onload = function(){
    var ctx = document.getElementById("schedule-canvas");
    var paramsShedule = window.schedule;

    const getSuitableY = (y, yArray = [], direction) => {
        let result = y;
        yArray.forEach((existedY) => {
            if (existedY - 14 < result && existedY + 14 > result) {
                if (direction === "right") {
                    result = existedY + 14;
                } else {
                    result = existedY - 14;
                }
            }
        });
        return result;
    };

    const getOriginPoints = (source, center, l) => {
        let a = {x: 0, y: 0};
        var dx = (center.x - source.x) / l
        var dy = (center.y - source.y) / l
        a.x = center.x + l * dx
        a.y = center.y + l * dy
        return a
    };

    const options = {
        responsive: true,
        cutout: '75%',
        plugins: {
            legend: {
                display: false,
            },
        },
        layout: {
            padding: {
                top: 30,
                left: 110,
                right: 110,
                bottom: 30
            }
        }
    };
    const plugins = [
    {
    afterDraw: (chart) => {
        const ctx = chart.ctx;
        ctx.save();
        //ctx.font = "10px 'Averta Std CY'";
        const leftLabelCoordinates = [];
        const rightLabelCoordinates = [];
        const chartCenterPoint = {
            x: (chart.chartArea.right - chart.chartArea.left) / 2 + chart.chartArea.left,
            y: (chart.chartArea.bottom - chart.chartArea.top) / 2 + chart.chartArea.top
        };

        chart.config.data.labels.forEach((label, i) => {
            const meta = chart.getDatasetMeta(0);
            const arc = meta.data[i];
            const dataset = chart.config.data.datasets[0];
            const optLabels = chart.config.data.labels;

            const centerPoint = arc.getCenterPoint();

            let color = '#D0D5DD';
            let labelColor = chart.config._config.data.datasets[0].backgroundColor[i];


            const angle = Math.atan2(
            centerPoint.y - chartCenterPoint.y,
            centerPoint.x - chartCenterPoint.x
            );

            let originPoint = getOriginPoints(chartCenterPoint, centerPoint, arc.outerRadius)

            const point2X =
            chartCenterPoint.x + Math.cos(angle) * (centerPoint.x < chartCenterPoint.x ? arc.outerRadius : arc.outerRadius );
            let point2Y =
            chartCenterPoint.y + Math.sin(angle) * (centerPoint.y < chartCenterPoint.y ? arc.outerRadius + 100 : arc.outerRadius + 100);

            let suitableY,
                countElement = optLabels.length;
            if(countElement == 5) {
                if (point2X < chartCenterPoint.x) {
                    // on the left
                    if(point2Y < chartCenterPoint.y) {
                        suitableY = getSuitableY(point2Y + 50, leftLabelCoordinates, "left");
                    } else {
                        suitableY = getSuitableY(point2Y, leftLabelCoordinates, "left");
                    }
                    
                } else {
                    // on the right
                    if(point2Y > chartCenterPoint.y) {
                        suitableY = getSuitableY(point2Y - 60, rightLabelCoordinates, "right");
                    } else {
                        suitableY = getSuitableY(point2Y + 50, rightLabelCoordinates, "right");
                    }
                }
            }

            if(countElement == 4){
                if (point2X < chartCenterPoint.x) {
                    // on the left
                    if(point2Y < chartCenterPoint.y) {
                        suitableY = getSuitableY(point2Y + 50, leftLabelCoordinates, "left");
                    } else {
                        suitableY = getSuitableY(point2Y - 50, leftLabelCoordinates, "left");
                    }
                    
                } else {
                    // on the right
                    if(point2Y > chartCenterPoint.y) {
                        suitableY = getSuitableY(point2Y - 50, rightLabelCoordinates, "right");
                    } else {
                        suitableY = getSuitableY(point2Y + 50, rightLabelCoordinates, "right");
                    }
                }
            }

            point2Y = suitableY;

            let value = optLabels[i];
            
            let edgePointX = point2X < chartCenterPoint.x ? chartCenterPoint.x - arc.outerRadius - 50 : chartCenterPoint.x + arc.outerRadius + 10;

            let edgePointY = point2Y < chartCenterPoint.y ? chartCenterPoint.y - arc.outerRadius - 10 : chartCenterPoint.y + arc.outerRadius + 10;

            if (point2X < chartCenterPoint.x) {
                leftLabelCoordinates.push(point2Y);
            } else {
                rightLabelCoordinates.push(point2Y);
            }
          
        const centerPoint1 = arc.getCenterPoint();

          ctx.lineWidth = 2;
          ctx.strokeStyle = color;
          ctx.beginPath();
          ctx.moveTo(centerPoint1.x, centerPoint1.y);
          ctx.lineTo(point2X, point2Y);
          ctx.stroke();
          
          ctx.beginPath();
          ctx.moveTo(point2X, point2Y);
          ctx.lineTo(edgePointX, point2Y);
          ctx.stroke();
          //fill custom label
          var dutsX;
          const labelAlignStyle = edgePointX < chartCenterPoint.x ? "right" : "left";
          if(countElement == 5){
            if(edgePointX < chartCenterPoint.x) {
                if(edgePointY < chartCenterPoint.y) {
                    dutsX = edgePointX + 40 + 50
                } else {
                    dutsX = edgePointX + 40
                }
            } else {
                if(edgePointY > chartCenterPoint.y) {
                    dutsX = edgePointX - 10 - 80; 
                } else {
                    dutsX = edgePointX - 10; 
                }
            }
            
          } 
          
          if(countElement == 4) {
            dutsX = edgePointX < chartCenterPoint.x ? edgePointX + 60 : edgePointX;
          }
          const labelX = dutsX;
          const labelY = point2Y - 7;
          ctx.textAlign = labelAlignStyle;
          ctx.textBaseline = "bottom";
          //ctx.font = "bold 12px Lato";
          // ctx.fillStyle = labelColor;
          ctx.fillText(value, labelX, labelY);
        });
        ctx.restore();
      }
    }
  ];

    var myChart = new Chart(ctx, {
        type: 'doughnut',
        plugins: plugins,
        options: options,
        data: {
            labels: window.schedule.labels,
            datasets: [{
                data: window.schedule.data,
                backgroundColor: window.schedule.backgroundColor,
                borderColor: window.schedule.backgroundColor,
                borderWidth: 1,
                polyline: {
                    formatter: (value) => `${value}`
                }
            }]
        }
    });
}