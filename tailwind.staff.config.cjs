const student = require("./tailwind.student.config.cjs");
module.exports = {
  ...student,
  content: [
    "./app/Views/auth/unified_login.php",
    "./app/Views/layouts/staff/**/*.php",
    "./app/Views/layouts/gsu_admin/**/*.php",
    "./app/Views/layouts/cashier/**/*.php",
    "./app/Views/gsu_admin/**/*.php",
    "./app/Views/cashier/**/*.php",
    "./public/js/staff-*.js",
  ],
  theme: {
    ...student.theme,
    extend: {
      ...student.theme.extend,
      colors: {
        ...student.theme.extend.colors,
        "gray-3": "#FAFAFA",
        graydark: "#333A48",
        "gsu-blue": "#1e40af",
        "gsu-dark": "#1e293b",
        "gsu-gold": "#f59e0b",
        "gsu-accent": "#3b82f6",
        navy: "#0f172a",
      },
    },
  },
};
