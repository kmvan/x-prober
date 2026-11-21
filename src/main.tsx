import { createRoot } from "react-dom/client";

import { Bootstrap } from "./Components/Bootstrap/components/index.js";

const container = document.getElementById("root");

if (!container) {
  throw new Error("Root container not found");
}

createRoot(container).render(<Bootstrap />);
