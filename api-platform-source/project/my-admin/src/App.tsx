import { Admin } from "react-admin";
import { Layout } from "./Layout";
import { HydraAdmin } from "@api-platform/admin";

// export const App = () => <Admin layout={Layout}></Admin>;
export const App = () => <HydraAdmin entrypoint="http://symfony.test/api/" />;

