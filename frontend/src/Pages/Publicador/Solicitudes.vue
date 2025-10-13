<template>
  <div>
    <h1>Solicitudes</h1>
    <a-row :gutter="16">
      <a-col :span="16">
        <a-card title="Lista de Solicitudes">
          <a-table :columns="columns" :data-source="solicitudes" :loading="loading">
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
              <div style="padding: 8px">
                <a-input
                  ref="searchInput"
                  :placeholder="`Search ${column.dataIndex}`"
                  :value="selectedKeys[0]"
                  style="width: 188px; margin-bottom: 8px; display: block"
                  @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                  @pressEnter="() => handleSearch(selectedKeys, confirm, column.dataIndex)"
                />
                <a-button
                  type="primary"
                  size="small"
                  style="width: 90px; margin-right: 8px"
                  @click="() => handleSearch(selectedKeys, confirm, column.dataIndex)"
                >
                  <template #icon><SearchOutlined /></template>
                  Search
                </a-button>
                <!-- <a-button size="small" style="width: 90px" @click="() => handleReset(clearFilters)">
                  Reset
                </a-button> -->
              </div>
            </template>
            <template #customFilterIcon="{ filtered }">
              <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>
            <template #bodyCell="{ column, record }">
              <template v-if="column.key === 'action'">
                <a-button-group>
                  <a-button type="primary" @click="showApproveModal(record.id)">Aprobar</a-button>
                  <a-button type="danger" @click="showRejectModal(record.id)">Rechazar</a-button>
                </a-button-group>
              </template>
            </template>
          </a-table>
        </a-card>
      </a-col>
      <a-col :span="8">
        <a-card title="Estado de Solicitudes">
          <pie-chart :data="chartData" />
        </a-card>
      </a-col>
    </a-row>
    <a-modal
      v-model:visible="approveModalVisible"
      title="Confirmar Aprobación"
      @ok="handleApprove"
    >
      <p>¿Está seguro de que desea aprobar esta solicitud?</p>
    </a-modal>
    <a-modal
      v-model:visible="rejectModalVisible"
      title="Confirmar Rechazo"
      @ok="handleReject"
    >
      <p>¿Está seguro de que desea rechazar esta solicitud?</p>
    </a-modal>
  </div>
</template>

<script>
import { ref, onMounted } from "vue";
import { solicitudesAPI } from "@/services/api";
import { Modal } from "ant-design-vue";
import { SearchOutlined } from "@ant-design/icons-vue";

export default {
  name: "Solicitudes",
  components: {
    "pie-chart": Pie,
    SearchOutlined,
  },
  setup() {
    const solicitudes = ref([]);
    const loading = ref(false);
    const chartData = ref([]);
    const approveModalVisible = ref(false);
    const rejectModalVisible = ref(false);
    const selectedSolicitudId = ref(null);
    const searchInput = ref();
    const searchText = ref("");
    const searchedColumn = ref("");

    const columns = [
      {
        title: "ID",
        dataIndex: "id",
        key: "id",
      },
      {
        title: "Servicio",
        dataIndex: "service",
        key: "service",
        customFilterDropdown: true,
        onFilter: (value, record) =>
          record.service.toString().toLowerCase().includes(value.toLowerCase()),
        onFilterDropdownVisibleChange: (visible) => {
          if (visible) {
            setTimeout(() => {
              searchInput.value.focus();
            }, 100);
          }
        },
        // customFilterIcon: filtered => <SearchOutlined style={{ color: filtered ? '#108ee9' : undefined }} />,
      },
      {
        title: "Usuario",
        dataIndex: "user",
        key: "user",
      },
      {
        title: "Estado",
        dataIndex: "status",
        key: "status",
        filters: [
          { text: "Pending", value: "Pending" },
          { text: "Approved", value: "Approved" },
          { text: "Rejected", value: "Rejected" },
        ],
        onFilter: (value, record) => record.status.indexOf(value) === 0,
      },
      {
        title: "Fecha",
        dataIndex: "date",
        key: "date",
      },
      {
        title: "Acción",
        key: "action",
      },
    ];

    const fetchSolicitudes = async () => {
      loading.value = true;
      try {
        const response = await solicitudesAPI.getSolicitudes();
        solicitudes.value = response.data;
        updateChartData(response.data);
      } catch (error) {
        console.error("Error fetching solicitudes:", error);
      } finally {
        loading.value = false;
      }
    };

    const updateChartData = (data) => {
      const statusCounts = data.reduce((acc, curr) => {
        acc[curr.status] = (acc[curr.status] || 0) + 1;
        return acc;
      }, {});

      chartData.value = Object.keys(statusCounts).map((key) => ({
        type: key,
        value: statusCounts[key],
      }));
    };

    const showApproveModal = (id) => {
      selectedSolicitudId.value = id;
      approveModalVisible.value = true;
    };

    const showRejectModal = (id) => {
      selectedSolicitudId.value = id;
      rejectModalVisible.value = true;
    };

    const handleApprove = async () => {
      try {
        await solicitudesAPI.approveSolicitud(selectedSolicitudId.value);
        fetchSolicitudes();
      } catch (error) {
        console.error("Error approving solicitud:", error);
      } finally {
        approveModalVisible.value = false;
      }
    };

    const handleReject = async () => {
      try {
        await solicitudesAPI.rejectSolicitud(selectedSolicitudId.value);
        fetchSolicitudes();
      } catch (error) {
        console.error("Error rejecting solicitud:", error);
      } finally {
        rejectModalVisible.value = false;
      }
    };

    const handleSearch = (selectedKeys, confirm, dataIndex) => {
      confirm();
      searchText.value = selectedKeys[0];
      searchedColumn.value = dataIndex;
    };

    const handleReset = (clearFilters) => {
      clearFilters();
      searchText.value = "";
    };

    onMounted(() => {
      fetchSolicitudes();
    });

    return {
      solicitudes,
      loading,
      columns,
      chartData,
      approveModalVisible,
      rejectModalVisible,
      showApproveModal,
      showRejectModal,
      handleApprove,
      handleReject,
      searchInput,
      searchText,
      searchedColumn,
      handleSearch,
      handleReset,
    };
  },
};
</script>

<style scoped>
</style>