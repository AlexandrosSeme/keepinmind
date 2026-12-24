import "i18next";
import type { ElResources } from "./resources";

declare module "i18next" {
  interface CustomTypeOptions {
    defaultNS: "common";
    resources: ElResources;
  }
}
