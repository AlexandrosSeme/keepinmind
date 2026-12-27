import type { FC } from "react";
import { MelosMark } from "@/shared/ui";

/** Melos mark for printed cards. */
const GymLogo: FC = () => {
  return (
    <div className="logo-g">
      <MelosMark title="Melos" />
    </div>
  );
};

export default GymLogo;
